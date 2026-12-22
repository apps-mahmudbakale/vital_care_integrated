<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tonysm\RichTextLaravel\Models\RichText;

/**
 * Migrates encounters: main_appointment → appointments,
 * main_patientvisit → check_ins, main_consultationnote → rich_texts
 * (presenting_complaint / treatment_plan fields on the check-in).
 */
class VisitMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'visits',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 500);
        $limit = isset($options['limit']) ? (int) $options['limit'] : null;

        // Preload lookup maps.
        $patientMap = $this->resolver->patientMap();
        $clinicMap = $this->buildMap('main_clinic', 'clinics');
        $specialtyMap = $this->buildMap('main_specialty', 'specialties');
        $apptTypeMap = $this->buildMap('main_appointmenttype', 'appointment_types');
        $locationClinic = $this->source->tableExists('main_location')
            ? DB::connection('fmc_source')->table('main_location')->pluck('clinic_id', 'id')->all()
            : [];
        $staffMap = $this->staffMap();

        $this->source->chunk('main_patientvisit', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $clinicMap, $specialtyMap, $apptTypeMap, $locationClinic, $staffMap, $limit) {
            if ($limit !== null && $stats['total'] >= $limit) {
                return;
            }
            $stats['total']++;

            try {
                $status = $this->processVisit($row, $batch->id, $patientMap, $clinicMap, $specialtyMap, $apptTypeMap, $locationClinic, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'visits', 'main_patientvisit', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processVisit(object $row, int $batchId, array $patientMap, array $clinicMap, array $specialtyMap, array $apptTypeMap, array $locationClinic, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_patientvisit', $srcId, 'check_ins')) {
            return 'skipped';
        }

        // main_patientvisit has no patient_id — resolve via its appointment.
        $appt = $row->appointment_id
            ? DB::connection('fmc_source')->table('main_appointment')->where('id', $row->appointment_id)->first()
            : null;

        $patientId = $appt?->patient_id ? ($patientMap[$appt->patient_id] ?? null) : null;
        if (! $patientId) {
            return 'skipped'; // appointment/patient not migrated
        }

        // Resolve clinic via location → main_location.clinic_id → main_clinic.
        $clinicId = null;
        if ($row->location_id && isset($locationClinic[$row->location_id])) {
            $clinicId = $clinicMap[$locationClinic[$row->location_id]] ?? null;
        }

        $appointmentId = $row->appointment_id
            ? $this->resolver->mappedId('main_appointment', (int) $row->appointment_id, 'appointments')
            : null;
        $specialtyId = $appt?->specialty_id ? ($specialtyMap[$appt->specialty_id] ?? null) : null;
        $apptTypeId = null;

        $status = strtolower((string) ($row->status ?: 'concluded'));
        if (! in_array($status, ['active', 'cancelled', 'concluded', 'blocked'], true)) {
            $status = 'concluded';
        }

        $id = (int) DB::connection('fmc_target')->table('check_ins')->insertGetId([
            'branch_id' => 1,
            'patient_id' => $patientId,
            'check_in_date' => $row->create_time ? \Carbon\Carbon::parse($row->create_time)->toDateString() : now()->toDateString(),
            'clinic_id' => $clinicId,
            'appointment_type_id' => $apptTypeId,
            'specialty_id' => $specialtyId,
            'appointment_id' => $appointmentId,
            'status' => $status,
            'charted_at' => SourceTime::dt($row->concluded_on ?: $row->create_time),
            'created_at' => SourceTime::dt($row->create_time) ?: now(),
            'updated_at' => SourceTime::dt($row->concluded_on ?: $row->create_time) ?: now(),
        ]);

        $this->resolver->markMapped('main_patientvisit', $srcId, 'check_ins', $id, $batchId);

        return 'success';
    }

    /** Migrate main_appointment rows that are referenced (all of them, cheap). */
    public function migrateAppointments(array $options = []): array
    {
        $stats = $this->tally();
        $patientMap = $this->resolver->patientMap();
        $clinicMap = $this->buildMap('main_clinic', 'clinics');
        $specialtyMap = $this->buildMap('main_specialty', 'specialties');
        $apptTypeMap = $this->buildMap('main_appointmenttype', 'appointment_types');
        $staffMap = $this->staffMap();

        $this->source->chunk('main_appointment', 'id', 500, null, function ($row) use (&$stats, $patientMap, $clinicMap, $specialtyMap, $staffMap) {
            $stats['total']++;
            try {
                $srcId = (int) $row->id;
                if ($this->resolver->mappedId('main_appointment', $srcId, 'appointments')) {
                    $stats['skipped']++;
                    return;
                }
                $patientId = $patientMap[$row->patient_id] ?? null;
                if (! $patientId) {
                    $stats['skipped']++;
                    return;
                }

                // appointment_type: department has no direct target col; use specialty only.
                $status = strtolower((string) ($row->status ?: 'scheduled'));
                if (! in_array($status, ['scheduled', 'completed', 'cancelled', 'no_show'], true)) {
                    $status = 'scheduled';
                }

                $id = (int) DB::connection('fmc_target')->table('appointments')->insertGetId([
                    'branch_id' => 1,
                    'patient_id' => $patientId,
                    'appointment_type_id' => null,
                    'clinic_id' => $row->clinic_id ? ($clinicMap[$row->clinic_id] ?? null) : null,
                    'specialty_id' => $row->specialty_id ? ($specialtyMap[$row->specialty_id] ?? null) : null,
                    'start_at' => SourceTime::dt($row->start ?: $row->create_time),
                    'end_at' => SourceTime::dt($row->end),
                    'is_all_day' => (bool) $row->all_day,
                    'is_follow_up' => (bool) $row->follow_up,
                    'status' => $status,
                    'notes' => $row->cancellation_reason,
                    'created_by' => $row->create_uid_id ? ($staffMap[$row->create_uid_id] ?? null) : null,
                    'created_at' => SourceTime::dt($row->create_time) ?: now(),
                    'updated_at' => now(),
                ]);

                $this->resolver->markMapped('main_appointment', $srcId, 'appointments', $id);
                $stats['success']++;
            } catch (\Throwable $e) {
                $stats['failed']++;
            }
        });

        return $stats;
    }

    /**
     * Consultation notes → rich_texts rows on the migrated check-in.
     * type=complaint → presenting_complaint, type=plan → treatment_plan.
     * Other types are appended as additional rich_text rows (field=addendum_{type}).
     */
    public function migrateConsultationNotes(int $batchId, array $options = []): array
    {
        $stats = $this->tally();
        $visitMap = $this->buildReverseVisitMap();
        $admissionMap = $this->buildReverseAdmissionMap();
        $staffMap = $this->staffMap();

        $fieldMap = [
            'complaint' => 'presenting_complaint',
            'plan' => 'treatment_plan',
        ];

        // rich_texts has UNIQUE(field, record_type, record_id) — merge all
        // notes of the same type per check-in into a single row.
        $groups = [];   // "type|recordId" => ['record_type','record_id','field','parts'=>[],'ids'=>[],'latest'=>null]
        $admissionNotes = []; // progress_reports rows (no uniqueness constraint)

        $this->source->chunk('main_consultationnote', 'id', 500, null, function ($row) use (&$stats, $visitMap, $admissionMap, $staffMap, $fieldMap, &$groups, &$admissionNotes) {
            $stats['total']++;
            $srcId = (int) $row->id;

            try {
                if ($row->visit_id && isset($visitMap[$row->visit_id])) {
                    $recordId = $visitMap[$row->visit_id];
                    $type = strtolower((string) ($row->type ?: 'note'));
                    $field = Str::limit($fieldMap[$type] ?? 'consultation_'.$type, 100, '');
                    $key = \App\Models\CheckIn::class.'|'.$recordId.'|'.$field;
                    $groups[$key] ??= [
                        'record_type' => \App\Models\CheckIn::class,
                        'record_id' => $recordId,
                        'field' => $field,
                        'parts' => [], 'ids' => [], 'latest' => null,
                    ];
                    $groups[$key]['parts'][] = (string) $row->text;
                    $groups[$key]['ids'][] = $srcId;
                    if (! $groups[$key]['latest'] || ($row->create_date ?? '') > $groups[$key]['latest']) {
                        $groups[$key]['latest'] = $row->create_date;
                    }
                } elseif ($row->admission_id && isset($admissionMap[$row->admission_id])) {
                    $type = strtolower((string) ($row->type ?: 'note'));
                    $admissionNotes[] = [
                        'admission_id' => $admissionMap[$row->admission_id],
                        'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'report' => '['.strtoupper($type).'] '.(string) $row->text,
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                        'src_id' => $srcId,
                    ];
                } else {
                    $stats['skipped']++;
                }
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batchId, 'visits', 'main_consultationnote', $srcId, $e->getMessage());
            }
        });

        // Insert merged rich_text rows.
        foreach ($groups as $group) {
            try {
                $body = '<div>'.implode('</div><div>', array_map(fn ($t) => nl2br(e($t)), $group['parts'])).'</div>';
                $values = [
                    'record_type' => $group['record_type'],
                    'record_id' => $group['record_id'],
                    'field' => $group['field'],
                    'body' => $body,
                    'updated_at' => SourceTime::dt($group['latest']) ?: now(),
                ];
                $exists = DB::connection('fmc_target')->table('rich_texts')
                    ->where('record_type', $group['record_type'])
                    ->where('record_id', $group['record_id'])
                    ->where('field', $group['field'])->exists();

                if ($exists) {
                    DB::connection('fmc_target')->table('rich_texts')
                        ->where('record_type', $group['record_type'])
                        ->where('record_id', $group['record_id'])
                        ->where('field', $group['field'])
                        ->update(['body' => $body, 'updated_at' => $values['updated_at']]);
                    $rtId = DB::connection('fmc_target')->table('rich_texts')
                        ->where('record_type', $group['record_type'])
                        ->where('record_id', $group['record_id'])
                        ->where('field', $group['field'])->value('id');
                } else {
                    $rtId = (int) DB::connection('fmc_target')->table('rich_texts')->insertGetId($values + [
                        'created_at' => SourceTime::dt($group['latest']) ?: now(),
                    ]);
                }

                foreach ($group['ids'] as $srcId) {
                    $this->resolver->markMapped('main_consultationnote', $srcId, 'rich_texts', (int) $rtId, $batchId);
                    $stats['success']++;
                }
            } catch (\Throwable $e) {
                $stats['failed'] += count($group['ids']);
                $this->logError($batchId, 'visits', 'main_consultationnote', null, $e->getMessage());
            }
        }

        // Insert admission progress reports.
        foreach ($admissionNotes as $note) {
            $srcId = $note['src_id'];
            try {
                if ($this->resolver->mappedId('main_consultationnote', $srcId, 'progress_reports')) {
                    $stats['skipped']++;
                    continue;
                }
                $id = (int) DB::connection('fmc_target')->table('progress_reports')->insertGetId([
                    'admission_id' => $note['admission_id'],
                    'user_id' => $note['user_id'],
                    'report' => $note['report'],
                    'created_at' => $note['created_at'],
                    'updated_at' => $note['updated_at'],
                ]);
                $this->resolver->markMapped('main_consultationnote', $srcId, 'progress_reports', $id, $batchId);
                $stats['success']++;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batchId, 'visits', 'main_consultationnote', $srcId, $e->getMessage());
            }
        }

        return $stats;
    }

    private function buildMap(string $srcTable, string $dstTable): array
    {
        // source id → target id via record mappings
        return DB::connection('fmc_target')->table('migration_record_mapping')
            ->where('source_system', 'fmc_kumo')
            ->where('source_table', $srcTable)
            ->where('target_table', $dstTable)
            ->where('status', 'migrated')
            ->pluck('target_record_id', 'source_record_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function buildReverseVisitMap(): array
    {
        return DB::connection('fmc_target')->table('migration_record_mapping')
            ->where('source_table', 'main_patientvisit')->where('target_table', 'check_ins')
            ->pluck('target_record_id', 'source_record_id')->map(fn ($v) => (int) $v)->all();
    }

    private function buildReverseAdmissionMap(): array
    {
        return DB::connection('fmc_target')->table('migration_record_mapping')
            ->where('source_table', 'admissions_admission')->where('target_table', 'admissions')
            ->pluck('target_record_id', 'source_record_id')->map(fn ($v) => (int) $v)->all();
    }

    private function staffMap(): array
    {
        return DB::connection('fmc_target')->table('migration_record_mapping')
            ->where('source_table', 'auth_user')->where('target_table', 'users')
            ->pluck('target_record_id', 'source_record_id')->map(fn ($v) => (int) $v)->all();
    }

    private function tally(): array
    {
        return ['total' => 0, 'success' => 0, 'skipped' => 0, 'failed' => 0];
    }

    private function finishBatch(MigrationBatch $batch, array $stats): void
    {
        $batch->update([
            'status' => 'completed',
            'finished_at' => now(),
            'total_records' => $stats['total'],
            'successful_records' => $stats['success'],
            'skipped_records' => $stats['skipped'],
            'failed_records' => $stats['failed'],
            'processed_records' => $stats['total'],
        ]);
    }

    private function logError(?int $batchId, string $module, ?string $table, ?int $recordId, string $message): void
    {
        DB::connection('fmc_target')->table('migration_errors')->insert([
            'batch_id' => $batchId,
            'module' => $module,
            'source_table' => $table,
            'source_record_id' => $recordId,
            'message' => Str::limit($message, 1000, ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
