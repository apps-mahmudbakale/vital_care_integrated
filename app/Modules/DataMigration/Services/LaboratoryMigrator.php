<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Laboratory: lab_patientlab → lab_requests,
 * lab_labresult → lab_results, lab_labresultdata → lab_result_items.
 */
class LaboratoryMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    private const STATUS_MAP = [
        'pending' => 'pending',
        'specimen' => 'pending',
        'done' => 'completed',
        'result_unapproved' => 'completed',
        'cancelled' => 'cancelled',
    ];

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'laboratory',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 1000);
        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $testMap = $this->mapTable('lab_lab', 'lab_tests');
        $templateMap = $this->mapTable('lab_template', 'lab_templates');
        $staffMap = $this->mapTable('auth_user', 'users');

        // Requests
        $this->source->chunk('lab_patientlab', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $testMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processRequest($row, $batch->id, $patientMap, $visitMap, $testMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'laboratory', 'lab_patientlab', (int) $row->id, $e->getMessage());
            }
        });

        // Results
        $this->source->chunk('lab_labresult', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $testMap, $templateMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processResult($row, $batch->id, $patientMap, $testMap, $templateMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'laboratory', 'lab_labresult', (int) $row->id, $e->getMessage());
            }
        });

        // Result data items
        $this->source->chunk('lab_labresultdata', 'id', $chunk, null, function ($row) use (&$stats, $batch) {
            $stats['total']++;
            try {
                $status = $this->processResultData($row, $batch->id);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'laboratory', 'lab_labresultdata', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processRequest(object $row, int $batchId, array $patientMap, array $visitMap, array $testMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('lab_patientlab', $srcId, 'lab_requests')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $testId = $row->lab_id ? ($testMap[$row->lab_id] ?? null) : null;
        if (! $testId) {
            return 'skipped'; // lab test master not migrated
        }

        $status = self::STATUS_MAP[strtolower((string) $row->status)] ?? 'pending';

        $id = (int) DB::connection('fmc_target')->table('lab_requests')->insertGetId([
            'queue_entry_id' => null,
            'branch_id' => 1,
            'patient_id' => $patientId,
            'check_in_id' => $row->visit_id ? ($visitMap[$row->visit_id] ?? null) : null,
            'test_id' => $testId,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'request_note' => $row->request_note,
            'request_ref' => 'FMC-LAB-'.$srcId,
            'priority' => $row->urgent ? 'urgent' : 'Regular',
            'status' => $status,
            'specimen_received_at' => in_array(strtolower((string) $row->status), ['specimen', 'done', 'result_unapproved'], true) ? SourceTime::dt($row->result_date ?: $row->create_date) : null,
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->result_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('lab_patientlab', $srcId, 'lab_requests', $id, $batchId);

        return 'success';
    }

    private function processResult(object $row, int $batchId, array $patientMap, array $testMap, array $templateMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('lab_labresult', $srcId, 'lab_results')) {
            return 'skipped';
        }

        $requestId = $row->request_id ? $this->resolver->mappedId('lab_patientlab', (int) $row->request_id, 'lab_requests') : null;
        if (! $requestId) {
            return 'skipped';
        }

        // test/template come from the parent request's lab_lab.
        $srcRequest = DB::connection('fmc_source')->table('lab_patientlab')->where('id', $row->request_id)->first();
        $testId = $srcRequest?->lab_id ? ($testMap[$srcRequest->lab_id] ?? null) : null;
        $labTest = $testId ? DB::connection('fmc_target')->table('lab_tests')->where('id', $testId)->first() : null;

        $patientId = $srcRequest ? ($patientMap[$srcRequest->patient_id] ?? null) : null;
        if (! $patientId) {
            return 'skipped';
        }

        $id = (int) DB::connection('fmc_target')->table('lab_results')->insertGetId([
            'patient_id' => $patientId,
            'lab_request_id' => $requestId,
            'lab_test_id' => $testId,
            'lab_template_id' => $labTest?->template_id ? ($templateMap[$labTest->template_id] ?? null) : null,
            'user_id' => $this->resolver->userId($staffMap, $row->create_user_id),
            'pathologist_comments' => $row->abnormal ? 'Abnormal result flagged in source system' : null,
            'is_approved' => $row->approve_date ? 1 : 0,
            'approved_by' => $row->approve_user_id ? ($staffMap[$row->approve_user_id] ?? null) : null,
            'approved_at' => SourceTime::dt($row->approve_date),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->approve_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('lab_labresult', $srcId, 'lab_results', $id, $batchId);

        return 'success';
    }

    private function processResultData(object $row, int $batchId): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('lab_labresultdata', $srcId, 'lab_result_items')) {
            return 'skipped';
        }

        $resultId = $row->lab_result_id ? $this->resolver->mappedId('lab_labresult', (int) $row->lab_result_id, 'lab_results') : null;
        $itemId = $row->template_data_id ? $this->resolver->mappedId('lab_templatedata', (int) $row->template_data_id, 'lab_template_items') : null;
        if (! $resultId || ! $itemId) {
            return 'skipped';
        }

        $id = (int) DB::connection('fmc_target')->table('lab_result_items')->insertGetId([
            'lab_result_id' => $resultId,
            'lab_template_item_id' => $itemId,
            'value' => Str::limit((string) ($row->value ?? ''), 4000, ''),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->resolver->markMapped('lab_labresultdata', $srcId, 'lab_result_items', $id, $batchId);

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
