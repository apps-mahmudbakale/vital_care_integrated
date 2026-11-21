<?php

namespace App\Services;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read model for the phase-5 ANC reports.
 *
 * All queries go through the standard Eloquent models so BranchScope (and the
 * super-admin bypass) applies exactly as it does everywhere else in the EMR.
 * Financial state is derived from the same AntenatalService used by the
 * coverage rules, so the register always agrees with billing.
 */
class AntenatalReportService
{
    public function __construct(private AntenatalService $antenatal) {}

    /** @param array<string, mixed> $filters */
    public function registerQuery(array $filters = []): Builder
    {
        $query = AntenatalEnrollment::with(['patient.user', 'package']);

        if (!empty($filters['from'])) {
            $query->whereDate('start_date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('start_date', '<=', $filters['to']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('is_active', (bool) $filters['status']);
        }
        if (!empty($filters['package_id'])) {
            $query->where('antenatal_package_id', $filters['package_id']);
        }

        return $query->latest('start_date');
    }

    /** @param array<string, mixed> $filters @return Collection<int, array<string, mixed>> */
    public function registerRows(array $filters = []): Collection
    {
        return $this->registerQuery($filters)->get()->map(function (AntenatalEnrollment $enrollment) {
            return [
                'id' => $enrollment->id,
                'enrollment_no' => $enrollment->enrollment_no,
                'patient' => $this->patientName($enrollment),
                'hospital_no' => $enrollment->patient?->hospital_no,
                'enrolled_at' => $enrollment->start_date?->toDateString(),
                'lmp' => $enrollment->lmp?->toDateString(),
                'edd' => $enrollment->edd?->toDateString(),
                'gestational_age' => $enrollment->gestational_age,
                'gravida' => $enrollment->gravida_label,
                'parity' => $enrollment->parity_label,
                'package' => $enrollment->package?->name ?? '—',
                'status' => $enrollment->is_active ? 'Active' : 'Completed',
                'payment_state' => $this->antenatal->packageIsPaid($enrollment) ? 'Paid' : 'Unpaid',
                'bill_ref' => $enrollment->bill_ref,
            ];
        });
    }

    /** @param array<string, mixed> $filters */
    public function visitQuery(array $filters = []): Builder
    {
        $query = AntenatalVisit::with([
            'enrollment.patient.user',
            'enrollment.package',
            'author',
            'labRequests.test',
            'radiologyRequests.test',
            'drugRequests.drug',
            'diagnoses.icd10',
        ]);

        if (!empty($filters['from'])) {
            $query->whereDate('visit_date', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('visit_date', '<=', $filters['to']);
        }
        if (!empty($filters['enrollment_id'])) {
            $query->where('antenatal_enrollment_id', $filters['enrollment_id']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        return $query->latest('visit_date');
    }

    /**
     * One row per visit, with investigation and prescription lines flattened
     * into readable cells for the Excel workbook.
     *
     * @param array<string, mixed> $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function visitRows(array $filters = []): Collection
    {
        return $this->visitQuery($filters)->get()->map(function (AntenatalVisit $visit) {
            $enrollment = $visit->enrollment;

            return [
                'id' => $visit->id,
                'visit_no' => $visit->visit_no,
                'visit_date' => $visit->visit_date?->toDateTimeString(),
                'enrollment_no' => $enrollment?->enrollment_no,
                'patient' => $enrollment ? $this->patientName($enrollment) : null,
                'hospital_no' => $enrollment?->patient?->hospital_no,
                'package' => $enrollment?->package?->name ?? '—',
                'weight_kg' => $visit->weight_kg,
                'blood_pressure' => trim(($visit->systolic ?? '') . '/' . ($visit->diastolic ?? ''), '/'),
                'pulse' => $visit->pulse,
                'temperature' => $visit->temperature,
                'fundal_height_cm' => $visit->fundal_height_cm,
                'fetal_heart_rate' => $visit->fetal_heart_rate,
                'presentation' => $visit->presentation,
                'lie' => $visit->lie,
                'engagement' => $visit->engagement,
                'complaint' => $visit->complaint,
                'assessment' => $visit->assessment,
                'plan' => $visit->plan,
                'follow_up_date' => $visit->follow_up_date?->toDateString(),
                'diagnoses' => $visit->diagnoses
                    ->map(fn ($d) => $d->icd10?->name ?? $d->icd10_code ?? $d->description ?? 'Diagnosis')
                    ->filter()
                    ->implode('; '),
                'investigations' => $visit->labRequests
                    ->map(fn ($r) => 'LAB: ' . ($r->test?->name ?? 'Test #' . $r->test_id))
                    ->concat($visit->radiologyRequests->map(
                        fn ($r) => 'SCAN: ' . ($r->test?->name ?? 'Scan #' . $r->radiology_test_id)
                    ))
                    ->implode('; '),
                'prescriptions' => $visit->drugRequests
                    ->map(fn ($r) => ($r->drug?->name ?? 'Drug #' . $r->drug_id)
                        . ' x' . ($r->quantity ?? 1)
                        . ($r->dosage ? ' (' . $r->dosage . ')' : ''))
                    ->implode('; '),
                'fulfilment_locations' => collect($visit->fulfilment_locations ?? [])
                    ->filter()
                    ->map(fn ($key, $service) => ucfirst($service) . ': ' . app(AntenatalServicePointService::class)->label($key))
                    ->implode('; '),
                'author' => $visit->author?->FullName() ?? $visit->author?->name,
                'status' => $visit->status,
            ];
        });
    }

    /**
     * Reconcile one episode's package charge and downstream orders against the
     * shared bill reference. Used by the report views so the numbers tie back
     * to billing without duplicating coverage rules.
     *
     * @return array<string, mixed>
     */
    public function reconciliation(AntenatalEnrollment $enrollment): array
    {
        $enrollment->loadMissing([
            'patient.user',
            'package',
            'labRequests.test',
            'radiologyRequests.test',
            'drugRequests.drug',
        ]);

        $charges = $enrollment->bill_ref
            ? Billing::where('bill_ref', $enrollment->bill_ref)->get()
            : collect();

        $packageCharges = $charges->filter(
            fn (Billing $charge) => str_starts_with(strtolower((string) $charge->service), 'antenatal')
        )->values();

        $orders = collect()
            ->concat($enrollment->labRequests->map(fn ($r) => [
                'type' => 'Laboratory',
                'service' => $r->test?->name ?? 'Test #' . $r->test_id,
                'request_ref' => $r->request_ref,
                'status' => $r->status,
            ]))
            ->concat($enrollment->radiologyRequests->map(fn ($r) => [
                'type' => 'Radiology',
                'service' => $r->test?->name ?? 'Scan #' . $r->radiology_test_id,
                'request_ref' => $r->request_ref,
                'status' => $r->status,
            ]))
            ->concat($enrollment->drugRequests->map(fn ($r) => [
                'type' => 'Pharmacy',
                'service' => $r->drug?->name ?? 'Drug #' . $r->drug_id,
                'request_ref' => $r->bill_ref,
                'status' => $r->status,
            ]))
            ->values();

        return [
            'bill_ref' => $enrollment->bill_ref,
            'package_paid' => $this->antenatal->packageIsPaid($enrollment),
            'package_charges' => $packageCharges->map(fn (Billing $charge) => [
                'service' => $charge->service,
                'gross' => (float) ($charge->gross_amount ?? $charge->amount),
                'payable' => (float) ($charge->payable_amount ?? $charge->amount),
                'settled' => $charge->isSettled(),
            ])->all(),
            'other_charge_total' => (float) $charges
                ->reject(fn (Billing $charge) => str_starts_with(strtolower((string) $charge->service), 'antenatal'))
                ->sum(fn (Billing $charge) => (float) ($charge->payable_amount ?? $charge->amount)),
            'orders' => $orders->all(),
        ];
    }

    private function patientName(AntenatalEnrollment $enrollment): string
    {
        $patient = $enrollment->patient;

        if (!$patient instanceof Patient) {
            return 'Unknown patient';
        }

        $name = $patient->user?->FullName();

        return $name ?: ($patient->hospital_no ? 'Patient ' . $patient->hospital_no : 'Unknown patient');
    }
}
