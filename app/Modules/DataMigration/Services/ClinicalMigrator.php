<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Clinical records: main_patientdiagnosis → diagnoses,
 * main_patientvital → vital_readings, main_patientallergy → allergies.
 */
class ClinicalMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'clinical',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 1000);
        $limit = isset($options['limit']) ? (int) $options['limit'] : null;

        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $admissionMap = $this->mapTable('admissions_admission', 'admissions');
        $icdMap = $this->mapTable('main_diagnosis', 'icd10s');
        $vitalRefMap = $this->mapTable('main_vital', 'vital_references');
        $staffMap = $this->mapTable('auth_user', 'users');

        // --- Diagnoses (95k source rows is the dictionary; patientdiagnosis is the link) ---
        $this->source->chunk('main_patientdiagnosis', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $admissionMap, $icdMap, $staffMap, $limit) {
            if ($limit !== null && $stats['total'] >= $limit) {
                return;
            }
            $stats['total']++;
            try {
                $status = $this->processDiagnosis($row, $batch->id, $patientMap, $visitMap, $admissionMap, $icdMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'clinical', 'main_patientdiagnosis', (int) $row->id, $e->getMessage());
            }
        });

        // --- Vitals ---
        $this->source->chunk('main_patientvital', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $admissionMap, $vitalRefMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processVital($row, $batch->id, $patientMap, $visitMap, $admissionMap, $vitalRefMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'clinical', 'main_patientvital', (int) $row->id, $e->getMessage());
            }
        });

        // --- Allergies ---
        $this->source->chunk('main_patientallergy', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processAllergy($row, $batch->id, $patientMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'clinical', 'main_patientallergy', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processDiagnosis(object $row, int $batchId, array $patientMap, array $visitMap, array $admissionMap, array $icdMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_patientdiagnosis', $srcId, 'diagnoses')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $checkInId = $row->visit_id ? ($visitMap[$row->visit_id] ?? null) : null;
        $admissionId = ! $checkInId && $row->admission_id ? ($admissionMap[$row->admission_id] ?? null) : null;
        // diagnoses has no admission_id column — admission diagnoses attach to patient only.
        $icdId = $row->diagnosis_id ? ($icdMap[$row->diagnosis_id] ?? null) : null;

        $status = strtolower((string) ($row->status ?: 'active'));
        if (! in_array($status, ['active', 'resolved', 'chronic'], true)) {
            $status = 'active';
        }

        $id = (int) DB::connection('fmc_target')->table('diagnoses')->insertGetId([
            'patient_id' => $patientId,
            'check_in_id' => $checkInId,
            'icd_10_id' => $icdId,
            'notes' => $row->comment,
            'presenting_complain' => null,
            'treatment_plan' => null,
            'status' => $status,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('main_patientdiagnosis', $srcId, 'diagnoses', $id, $batchId);

        return 'success';
    }

    private function processVital(object $row, int $batchId, array $patientMap, array $visitMap, array $admissionMap, array $vitalRefMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_patientvital', $srcId, 'vital_readings')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $refId = $row->type_id ? ($vitalRefMap[$row->type_id] ?? null) : null;
        if (! $refId) {
            // No reference — still keep the reading? vital_readings.vital_reference_id
            // is required for display; skip unmappable types but record.
            return 'skipped';
        }

        $checkInId = $row->visit_id ? ($visitMap[$row->visit_id] ?? null) : null;

        $id = (int) DB::connection('fmc_target')->table('vital_readings')->insertGetId([
            'patient_id' => $patientId,
            'vital_reference_id' => $refId,
            'value' => Str::limit((string) ($row->value ?? ''), 250, ''),
            'check_in_id' => $checkInId,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id, $row->edit_user_id),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->edit_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('main_patientvital', $srcId, 'vital_readings', $id, $batchId);

        return 'success';
    }

    private function processAllergy(object $row, int $batchId, array $patientMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_patientallergy', $srcId, 'allergies')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $severity = match (strtolower((string) ($row->type ?? ''))) {
            'severe', 'life-threatening' => 'severe',
            'moderate' => 'moderate',
            'mild' => 'mild',
            default => null,
        };

        $id = (int) DB::connection('fmc_target')->table('allergies')->insertGetId([
            'patient_id' => $patientId,
            'allergy_name' => Str::limit((string) ($row->allergen ?? 'Unknown'), 250, ''),
            'reaction' => $row->reaction,
            'severity' => $severity,
            'user_id' => $this->resolver->userId($staffMap, $row->create_user_id),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('main_patientallergy', $srcId, 'allergies', $id, $batchId);

        return 'success';
    }

    private function mapTable(string $srcTable, string $dstTable): array
    {
        return DB::connection('fmc_target')->table('migration_record_mapping')
            ->where('source_system', 'fmc_kumo')
            ->where('source_table', $srcTable)
            ->where('target_table', $dstTable)
            ->where('status', 'migrated')
            ->pluck('target_record_id', 'source_record_id')
            ->map(fn ($v) => (int) $v)
            ->all();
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
