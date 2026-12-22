<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Radiology: radiology_patientscan → radiology_requests,
 * radiology_patientscannote → radiology_results (findings/image).
 */
class RadiologyMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    private const STATUS_MAP = [
        'pending' => 'pending',
        'done' => 'completed',
        'cancelled' => 'cancelled',
    ];

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'radiology',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 1000);

        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $scanMap = $this->mapTable('radiology_scan', 'radiology_tests');
        $staffMap = $this->mapTable('auth_user', 'users');

        $this->source->chunk('radiology_patientscan', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $scanMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processRequest($row, $batch->id, $patientMap, $visitMap, $scanMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'radiology', 'radiology_patientscan', (int) $row->id, $e->getMessage());
            }
        });

        $this->source->chunk('radiology_patientscannote', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processNote($row, $batch->id, $patientMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'radiology', 'radiology_patientscannote', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processRequest(object $row, int $batchId, array $patientMap, array $visitMap, array $scanMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('radiology_patientscan', $srcId, 'radiology_requests')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        $testId = $row->scan_id ? ($scanMap[$row->scan_id] ?? null) : null;
        if (! $patientId || ! $testId) {
            return 'skipped';
        }

        $status = self::STATUS_MAP[strtolower((string) $row->status)] ?? 'pending';

        $id = (int) DB::connection('fmc_target')->table('radiology_requests')->insertGetId([
            'queue_entry_id' => null,
            'branch_id' => 1,
            'patient_id' => $patientId,
            'check_in_id' => $row->visit_id ? ($visitMap[$row->visit_id] ?? null) : null,
            'radiology_test_id' => $testId,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'request_note' => $row->request_note,
            'request_ref' => 'FMC-RAD-'.$srcId,
            'priority' => 'Regular',
            'status' => $status,
            'findings' => null,
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->approve_date ?: $row->cancel_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('radiology_patientscan', $srcId, 'radiology_requests', $id, $batchId);

        return 'success';
    }

    private function processNote(object $row, int $batchId, array $patientMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('radiology_patientscannote', $srcId, 'radiology_results')) {
            return 'skipped';
        }

        $requestId = $row->patient_scan_id ? $this->resolver->mappedId('radiology_patientscan', (int) $row->patient_scan_id, 'radiology_requests') : null;
        if (! $requestId) {
            return 'skipped';
        }

        $request = DB::connection('fmc_target')->table('radiology_requests')->where('id', $requestId)->first();
        if (! $request) {
            return 'skipped';
        }

        $id = (int) DB::connection('fmc_target')->table('radiology_results')->insertGetId([
            'patient_id' => $request->patient_id,
            'radiology_request_id' => $requestId,
            'radiology_test_id' => $request->radiology_test_id,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'radiologist_profile_id' => null,
            'findings' => $row->content,
            'is_approved' => 1,
            'image' => $row->attachment ?: null,
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('radiology_patientscannote', $srcId, 'radiology_results', $id, $batchId);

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
