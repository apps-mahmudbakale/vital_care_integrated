<?php

namespace App\Services;

use App\Models\DialysisSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read model for the Phase 6 dialysis reports.
 *
 * Every query goes through DialysisSession so BranchScope applies. The same
 * row-preparation methods feed the on-screen register, the CSV/XLSX exports and
 * the printable session summary, so the three outputs cannot disagree.
 */
class DialysisReportService
{
    /** @param array<string, mixed> $filters */
    public function registerQuery(array $filters = []): Builder
    {
        $query = DialysisSession::with([
            'patient.user',
            'dialysis',
            'station',
            'machine',
            'bills',
        ]);

        if (!empty($filters['from'])) {
            $query->whereDate('scheduled_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('scheduled_at', '<=', $filters['to']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['station_id'])) {
            $query->where('station_id', $filters['station_id']);
        }
        if (!empty($filters['machine_id'])) {
            $query->where('machine_id', $filters['machine_id']);
        }

        return $query->latest('scheduled_at');
    }

    /** @param array<string, mixed> $filters @return Collection<int, array<string, mixed>> */
    public function registerRows(array $filters = []): Collection
    {
        return $this->registerQuery($filters)->get()->map(function (DialysisSession $session) {
            return [
                'id' => $session->id,
                'session_no' => $session->session_no,
                'patient' => $session->patient?->user?->FullName() ?? '—',
                'hospital_no' => $session->patient?->hospital_no ?? '—',
                'date' => $session->scheduled_at?->format('d/m/Y H:i'),
                'schedule' => $session->schedule_label,
                'station' => $session->station?->name ?? '—',
                'machine' => $session->machine?->serial_no ?? '—',
                'status' => $session->status_label,
                'outcome' => $session->outcome_label ?? '—',
                'bill_ref' => $session->bill_ref ?? '—',
                'bill_status' => $this->billStatus($session),
                'amount' => number_format((float) $session->amount_billed, 2),
            ];
        });
    }

    /**
     * Sessions per station/machine, treatment hours and outcome distribution.
     * Date filters apply to scheduled_at, matching the register.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function utilisation(array $filters = []): array
    {
        $query = DialysisSession::with(['station', 'machine']);

        if (!empty($filters['from'])) {
            $query->whereDate('scheduled_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('scheduled_at', '<=', $filters['to']);
        }

        $sessions = $query->get();

        $byGroup = function (string $key) use ($sessions): Collection {
            return $sessions->groupBy(fn (DialysisSession $session) => $session->{$key}?->name ?? $session->{$key}?->serial_no ?? 'Unassigned')
                ->map(fn (Collection $group) => [
                    'sessions' => $group->count(),
                    'hours' => round($group->sum(fn (DialysisSession $session) => $this->hours($session)), 1),
                ])
                ->sortByDesc('sessions');
        };

        $outcomes = $sessions->groupBy(
            fn (DialysisSession $session) => $session->outcome_label ?? 'Not recorded'
        )->map->count()->sortByDesc(fn ($count) => $count);

        return [
            'sessions' => $sessions->count(),
            'completed' => $sessions->where('status', DialysisSession::STATUS_COMPLETED)->count(),
            'cancelled' => $sessions->where('status', DialysisSession::STATUS_CANCELLED)->count(),
            'hours' => round($sessions->sum(fn (DialysisSession $session) => $this->hours($session)), 1),
            'byStation' => $byGroup('station'),
            'byMachine' => $byGroup('machine'),
            'outcomes' => $outcomes,
        ];
    }

    private function hours(DialysisSession $session): float
    {
        if (!$session->started_at || !$session->ended_at) {
            return 0.0;
        }

        return max(0, $session->started_at->diffInMinutes($session->ended_at)) / 60;
    }

    private function billStatus(DialysisSession $session): string
    {
        $bill = $session->bills->first();

        return $bill ? ucfirst(str_replace('_', ' ', (string) $bill->status)) : 'No bill';
    }

    /**
     * Flat section/item/value rows used by both the Excel export and the print
     * view, so a clinician sees exactly the same figures in either format.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function summaryRows(DialysisSession $session): Collection
    {
        $session->loadMissing([
            'patient.user', 'dialysis', 'station', 'machine', 'user',
            'prescription', 'machineInfo', 'treatmentInfos', 'labResults.test',
            'medications.drug', 'medications.generic', 'measurements.vital',
            'fluidEntries', 'consents', 'bills',
        ]);

        $rows = [];
        $add = function (string $section, string $item, mixed $value) use (&$rows): void {
            $rows[] = ['section' => $section, 'item' => $item, 'value' => $value === null || $value === '' ? '—' : $value];
        };

        $add('Session', 'Session No', $session->session_no);
        $add('Session', 'Patient', $session->patient?->user?->FullName());
        $add('Session', 'Hospital No', $session->patient?->hospital_no);
        $add('Session', 'Treatment', $session->dialysis?->name);
        $add('Session', 'Station', $session->station?->name);
        $add('Session', 'Machine', $session->machine?->serial_no);
        $add('Session', 'Scheduled', $session->scheduled_at?->format('d M Y H:i'));
        $add('Session', 'Started', $session->started_at?->format('d M Y H:i'));
        $add('Session', 'Ended', $session->ended_at?->format('d M Y H:i'));
        $add('Session', 'Status', $session->status_label);
        $add('Session', 'Outcome', $session->outcome_label);

        $prescription = $session->prescription;
        if ($prescription) {
            $add('Prescription', 'Dialyzer', trim(($prescription->dialyzer_make ?? '') . ' ' . ($prescription->dialyzer_model ?? '')));
            $add('Prescription', 'Base sodium', $prescription->base_sodium_level);
            $add('Prescription', 'Base bicarbonate', $prescription->base_bicarb_level);
            $add('Prescription', 'Blood flow rate', $prescription->bfr);
            $add('Prescription', 'Dialysate flow rate', $prescription->dfr);
            $add('Prescription', 'Primary access', $prescription->primary_access);
            $add('Prescription', 'Duration', $prescription->duration);
            $add('Prescription', 'Weight', $prescription->weight);
        }

        $machine = $session->machineInfo;
        if ($machine) {
            $add('Machine checks', 'Conductivity (machine)', $machine->machine_conductivity);
            $add('Machine checks', 'Conductivity (manual)', $machine->manual_conductivity);
            $add('Machine checks', 'Temperature', $machine->machine_temperature);
            $add('Machine checks', 'pH', $machine->ph);
            $add('Machine checks', 'Alarms test', $machine->alarms_test_passed ? 'Passed' : 'Not passed');
            $add('Machine checks', 'Pressure holding test', $machine->pressure_holding_test_passed ? 'Passed' : 'Not passed');
            $add('Machine checks', 'Recirculation performed', $machine->recirculation_performed ? 'Yes' : 'No');
        }

        foreach ($session->treatmentInfos as $info) {
            $label = ucfirst(str_replace('_', ' ', (string) $info->type)) . ' treatment';
            $add($label, 'Weight', $info->weight);
            $add($label, 'BP', $info->systolic . '/' . $info->diastolic);
            $add($label, 'Pulse', $info->pulse);
            $add($label, 'Temperature', $info->temperature);
            $add($label, 'Complaints', $info->complaints);
        }

        foreach ($session->labResults as $lab) {
            $add('Labs', $lab->test?->name ?? 'Test #' . $lab->lab_test_id, $lab->value);
        }

        foreach ($session->medications as $medication) {
            $name = $medication->drug?->name ?? $medication->generic?->name ?? 'Medication #' . $medication->id;
            $add('Medications', $name, $medication->dosage);
        }

        foreach ($session->measurements as $measurement) {
            $add('Measurements', $measurement->vital?->name ?? 'Vital #' . $measurement->id, $measurement->value);
        }

        foreach ($session->fluidEntries as $entry) {
            $add('Fluid balance', $entry->administered_at?->format('d M H:i') . ' ' . ucfirst($entry->route), $entry->volume . ' ml');
        }
        $add('Fluid balance', 'Total', $session->fluidEntries->sum('volume') . ' ml');

        foreach ($session->consents as $consent) {
            $add('Consent', $consent->signed_by . ' (' . $consent->relationship . ')', $consent->signed_at?->format('d M Y H:i'));
        }

        foreach ($session->bills as $bill) {
            $add('Bills', $bill->bill_ref . ' — ' . $bill->service, '₦' . number_format((float) $bill->amount, 2));
        }

        return collect($rows);
    }
}
