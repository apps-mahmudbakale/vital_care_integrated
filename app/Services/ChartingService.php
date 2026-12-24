<?php

namespace App\Services;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\CheckIn;
use App\Models\Diagnosis;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\DrugRequest;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\OphthalmologyRecord;
use App\Models\ProcedureOrder;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\VitalReading;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Single persistence path for clinical charting.
 *
 * The legacy check-in route and the antenatal visit wizard both call store():
 * the only difference is the target encounter and the optional antenatal
 * episode/visit tags. Order and billing rows are created identically.
 */
class ChartingService
{
    public function __construct(private ServiceRequestHandler $requests)
    {
    }

    /**
     * @param  CheckIn|AntenatalVisit  $target  Encounter being charted
     * @param  array<string, mixed>  $data  Chart payload (Request::all() works)
     * @param  AntenatalEnrollment|null  $enrollment  Episode to tag orders with
     * @param  string|null  $billRef  Shared charge reference (antenatal visits)
     * @return array<string, int> Counts of persisted rows by type
     */
    public function store(
        Model $target,
        array $data,
        ?AntenatalEnrollment $enrollment = null,
        ?string $billRef = null
    ): array {
        $checkIn = $target instanceof CheckIn ? $target : null;
        $visit = $target instanceof AntenatalVisit ? $target : null;

        if (!$checkIn && !$visit) {
            throw new InvalidArgumentException('ChartingService expects a CheckIn or AntenatalVisit target.');
        }

        if ($visit) {
            $enrollment ??= $visit->enrollment;
            if ($enrollment && $enrollment->patient_id !== $visit->patient_id) {
                throw new InvalidArgumentException('Antenatal visit and enrollment belong to different patients.');
            }
        }

        $antenatalAttributes = $enrollment ? [
            'antenatal_enrollment_id' => $enrollment->id,
            'antenatal_visit_id' => $visit?->id,
        ] : [];

        $patient = $checkIn ? $checkIn->patient : $visit->patient;
        $userId = auth()->id();
        $checkInId = $checkIn?->id;

        $this->storeNarrative($checkIn, $visit, $data);
        $counts['vitals'] = $this->storeVitals($patient->id, $checkInId, $userId, $data, $antenatalAttributes);
        $counts['diagnoses'] = $this->storeDiagnoses($patient->id, $checkInId, $userId, $data, $antenatalAttributes);

        // Legacy charting used one random reference for all investigations;
        // antenatal visits supply their own stable reference.
        $legacyRef = null;
        $counts['lab_requests'] = 0;
        $counts['radiology_requests'] = 0;
        $counts['investigations'] = $this->storeInvestigations(
            $patient,
            $checkInId,
            $userId,
            $data,
            $antenatalAttributes,
            $billRef,
            $legacyRef,
            $counts,
            $enrollment,
            $visit
        );

        $counts['drug_requests'] = $this->storePrescriptions(
            $patient->id,
            $checkInId,
            $userId,
            $data,
            $antenatalAttributes,
            $billRef,
            $legacyRef,
            $enrollment,
            $visit
        );

        // procedure_orders requires a check-in; the antenatal wizard has no check-in.
        $counts['procedures'] = $checkIn ? $this->storeProcedures($checkIn, $patient->id, $userId, $data) : 0;

        $counts['ophthalmology'] = $checkIn ? $this->storeOphthalmology($checkIn, $patient->id, $userId, $data) : 0;

        if ($checkIn) {
            $checkIn->update([
                'status' => 'completed',
                'charted_at' => now(),
            ]);
            $checkIn->appointment()->update(['status' => 'completed']);
        } else {
            $visit->markCompleted();
        }

        return $counts;
    }

    private function storeNarrative(?CheckIn $checkIn, ?AntenatalVisit $visit, array $data): void
    {
        $complaint = $data['presenting_complaint'] ?? null;
        $findings  = $data['findings'] ?? null;
        $plan = $data['treatment_plan'] ?? null;

        if ($checkIn) {
            $checkIn->presenting_complaint = $complaint;
            $checkIn->findings = $findings;
            $checkIn->treatment_plan = $plan;
            $checkIn->save();

            return;
        }

        $visit->complaint = $data['complaint'] ?? $complaint;
        $visit->assessment = $data['assessment'] ?? null;
        $visit->plan = $data['plan'] ?? $plan;
        $visit->save();
    }

    private function storeVitals(int $patientId, ?int $checkInId, $userId, array $data, array $antenatal): int
    {
        $count = 0;

        foreach ($data['vitalsData'] ?? [] as $referenceId => $value) {
            if (!filled($value)) {
                continue;
            }

            VitalReading::create($antenatal + [
                'patient_id' => $patientId,
                'check_in_id' => $checkInId,
                'vital_reference_id' => $referenceId,
                'value' => $value,
                'user_id' => $userId,
            ]);
            $count++;
        }

        return $count;
    }

    private function storeDiagnoses(int $patientId, ?int $checkInId, $userId, array $data, array $antenatal): int
    {
        $count = 0;

        foreach ($data['diagnoses'] ?? [] as $diagnosis) {
            if (!isset($diagnosis['icd_10_id']) || !filled($diagnosis['icd_10_id'])) {
                continue;
            }

            Diagnosis::create($antenatal + [
                'patient_id' => $patientId,
                'check_in_id' => $checkInId,
                'icd_10_id' => $diagnosis['icd_10_id'],
                'notes' => $diagnosis['notes'] ?? '',
                'presenting_complain' => $data['presenting_complaint'] ?? null,
                'status' => $diagnosis['status'] ?? 'provisional',
                'treatment_plan' => $data['treatment_plan'] ?? null,
                'user_id' => $userId,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<string, int>  $counts  Mutated with lab/radiology counts
     */
    private function storeInvestigations(
        $patient,
        ?int $checkInId,
        $userId,
        array $data,
        array $antenatal,
        ?string $billRef,
        ?string &$legacyRef,
        array &$counts,
        ?AntenatalEnrollment $enrollment = null,
        ?AntenatalVisit $visit = null
    ): int {
        $count = 0;

        foreach ($data['investigations'] ?? [] as $investigation) {
            $type = $investigation['type'] ?? null;
            $testId = $investigation['id'] ?? null;

            // Custom (typed) investigations are find-or-created in the
            // radiology/investigation catalogue so they flow through the
            // normal request → worklist → billing pipeline.
            if ($type === 'radiology' && (! $testId || ! filled($testId)) && filled($investigation['name'] ?? null)) {
                $testId = $this->findOrCreateInvestigation($investigation['name']);
            }

            if (! $testId || ! filled($testId)) {
                continue;
            }

            $reference = $billRef ?? ($legacyRef ??= str()->random(6));
            $common = [
                'patient_id' => $patient->id,
                'check_in_id' => $checkInId,
                'user_id' => $userId,
                'request_note' => $investigation['notes'] ?? '',
                'request_ref' => $reference,
                'priority' => $investigation['priority'] ?? 'Regular',
                'status' => $investigation['status'] ?? 'Pending',
            ];

            if ($type === 'lab') {
                LabRequest::create($antenatal + $common + ['test_id' => $testId]);
                $test = LabTest::find($testId);
                $category = 'laboratory';
                $counts['lab_requests']++;
            } elseif ($type === 'radiology') {
                RadiologyRequest::create($antenatal + $common + ['radiology_test_id' => $testId]);
                $test = RadiologyTest::find($testId);
                $category = 'radiology';
                $counts['radiology_requests']++;
            } else {
                continue;
            }

            if ($test) {
                $this->requests->handleServiceRequest(
                    $test->name,
                    $patient->id,
                    $category,
                    $reference,
                    1,
                    $test,
                    $enrollment,
                    false,
                    $visit
                );
            }
            $count++;
        }

        return $count;
    }

    private function findOrCreateInvestigation(string $name): int
    {
        $name = trim($name);

        $test = RadiologyTest::where('name', $name)->first()
            ?? RadiologyTest::create([
                'radiology_category_id' => $this->otherInvestigationsCategoryId(),
                'name' => $name,
                'price' => 0,
            ]);

        return $test->id;
    }

    private function otherInvestigationsCategoryId(): int
    {
        return \App\Models\RadiologyCategory::firstOrCreate(
            ['name' => 'OTHER INVESTIGATIONS']
        )->id;
    }

    private function storePrescriptions(
        int $patientId,
        ?int $checkInId,
        $userId,
        array $data,
        array $antenatal,
        ?string $billRef,
        ?string $legacyRef,
        ?AntenatalEnrollment $enrollment = null,
        ?AntenatalVisit $visit = null
    ): int {
        $count = 0;

        foreach ($data['prescriptions'] ?? [] as $prescription) {
            $hasDrug = isset($prescription['drug_id']) && filled($prescription['drug_id']);
            $hasGeneric = isset($prescription['generic_name']) && filled($prescription['generic_name']);

            if (!$hasDrug && !$hasGeneric) {
                continue;
            }

            $notes = $prescription['notes'] ?? '';
            $reference = $billRef ?? $legacyRef ?? str()->random(6);

            DrugRequest::create($antenatal + [
                'patient_id' => $patientId,
                'check_in_id' => $checkInId,
                'drug_id' => $hasDrug ? $prescription['drug_id'] : null,
                'generic_id' => $prescription['generic_name'] ?? null,
                'store_id' => $prescription['store_id'] ?? null,
                'quantity' => 1,
                'dosage' => $prescription['dosage'] ?? '',
                'frequency' => $prescription['frequency'] ?? '',
                'duration' => $prescription['duration'] ?? '',
                'duration_unit' => $prescription['duration_unit'] ?? '',
                'notes' => $notes,
                'instruction' => $notes,
                'status' => 'pending',
                'user_id' => $userId,
                'bill_ref' => $reference,
            ]);

            // Pharmacy is normally charged at dispense. Only create a charge
            // here when the antenatal package actually covers the medicine.
            if ($enrollment) {
                $drug = $hasDrug
                    ? Drug::find($prescription['drug_id'])
                    : DrugGeneric::find($prescription['generic_name']);

                if ($drug) {
                    $this->requests->handleServiceRequest(
                        $drug->name,
                        $patientId,
                        'pharmacy',
                        $reference,
                        1,
                        $drug,
                        $enrollment,
                        true,
                        $visit
                    );
                }
            }

            $count++;
        }

        return $count;
    }

    private function storeProcedures(CheckIn $checkIn, int $patientId, $userId, array $data): int
    {
        $count = 0;

        foreach ($data['procedures'] ?? [] as $procedure) {
            if (!isset($procedure['procedure_id']) || !filled($procedure['procedure_id'])) {
                continue;
            }

            ProcedureOrder::create([
                'check_in_id' => $checkIn->id,
                'patient_id' => $patientId,
                'procedure_id' => $procedure['procedure_id'],
                'icd_10_id' => $procedure['icd_10_id'] ?? null,
                'notes' => $procedure['notes'] ?? '',
                'user_id' => $userId,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Save just the ophthalmic examination (VA / IOP / refraction) for a
     * check-in without touching the rest of the chart — used when an
     * optometrist fills the optical sheet while the visit stays open.
     */
    public function saveOphthalmology(CheckIn $checkIn, array $data, $userId): int
    {
        return $this->storeOphthalmology($checkIn, $checkIn->patient_id, $userId, $data);
    }

    /**
     * Persist an ophthalmology examination (VA / IOP / refraction sheet)
     * captured in the charting form's Ophthalmology tab.
     */
    private function storeOphthalmology(CheckIn $checkIn, int $patientId, $userId, array $data): int
    {
        $fields = [
            'va_od', 'va_os', 'va_ou',
            'va_pinhole_od', 'va_pinhole_os',
            'va_glasses_od', 'va_glasses_os',
            'va_disabilities', 'va_comment',
            'refraction_od', 'refraction_os',
            'iop_od', 'iop_os',
        ];

        $hasData = collect($fields)->contains(fn ($f) => filled($data[$f] ?? null))
            || ! empty($data['refraction']);

        if (! $hasData) {
            return 0;
        }

        // Re-charting updates the existing exam instead of duplicating it.
        $record = OphthalmologyRecord::where('check_in_id', $checkIn->id)->latest()->first();

        // Only apply filled values — a charting submit must not wipe optical
        // data an optometrist already recorded (empty inputs arrive as '').
        $attributes = [
            'patient_id' => $patientId,
            'check_in_id' => $checkIn->id,
            'branch_id' => session('active_branch_id') ?? $checkIn->branch_id ?? null,
            'user_id' => $userId,
            'visit_date' => $checkIn->created_at?->toDateString() ?? now()->toDateString(),
            // The charting complaint tab is the source of the chief complaint.
            'chief_complaint' => $checkIn->presenting_complaint
                ? strip_tags($checkIn->presenting_complaint->toHtml())
                : null,
            ...collect($data)->only($fields)->filter(fn ($v) => filled($v))->all(),
        ];

        if (! empty($data['refraction'])) {
            $attributes['refraction_data'] = $data['refraction'];
        }

        if ($record) {
            // Keep the original examiner credited — a charting submit by the
            // doctor must not re-attribute the optical exam to them.
            $record->update(collect($attributes)->except('user_id')->all());
        } else {
            OphthalmologyRecord::create($attributes);
        }

        return 1;
    }
}
