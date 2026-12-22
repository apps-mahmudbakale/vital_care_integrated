<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Procedures: procedures_patientprocedure → procedure_orders,
 * procedures_note → procedure_notes (via rich_texts fallback if table shape differs).
 */
class ProcedureMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'procedures',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 500);

        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $procedureMap = $this->mapTable('procedures_procedure', 'procedures');
        $icdMap = $this->mapTable('main_diagnosis', 'icd10s');
        $staffMap = $this->mapTable('auth_user', 'users');

        $this->source->chunk('procedures_patientprocedure', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $procedureMap, $icdMap, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->process($row, $batch->id, $patientMap, $visitMap, $procedureMap, $icdMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'procedures', 'procedures_patientprocedure', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function process(object $row, int $batchId, array $patientMap, array $visitMap, array $procedureMap, array $icdMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('procedures_patientprocedure', $srcId, 'procedure_orders')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        $procedureId = $row->procedure_id ? ($procedureMap[$row->procedure_id] ?? null) : null;
        if (! $patientId || ! $procedureId) {
            return 'skipped';
        }

        $srcStatus = strtolower((string) ($row->status ?: 'active'));
        $status = match ($srcStatus) {
            'cancelled' => 'cancelled',
            'active' => 'completed',
            default => 'completed',
        };

        // First linked diagnosis → icd_10_id.
        $icdId = DB::connection('fmc_source')->table('procedures_patientprocedure_diagnoses')
            ->where('patientprocedure_id', $srcId)->value('diagnosis_id');
        $icdTarget = $icdId ? ($icdMap[$icdId] ?? null) : null;

        $notes = [];
        if ($row->outcome) {
            $notes[] = 'Outcome: '.$row->outcome;
        }
        if ($row->cancellation_reason) {
            $notes[] = 'Cancellation: '.$row->cancellation_reason;
        }

        $id = (int) DB::connection('fmc_target')->table('procedure_orders')->insertGetId([
            'queue_entry_id' => null,
            'branch_id' => 1,
            'check_in_id' => $row->visit_id ? ($visitMap[$row->visit_id] ?? null) : null,
            'patient_id' => $patientId,
            'procedure_id' => $procedureId,
            'icd_10_id' => $icdTarget,
            'notes' => $notes ? Str::limit(implode(' | ', $notes), 2000, '') : null,
            'status' => $status,
            'start_time' => SourceTime::dt($row->create_date),
            'end_time' => $status === 'completed' ? SourceTime::dt($row->cancel_date ?: $row->create_date) : null,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->cancel_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('procedures_patientprocedure', $srcId, 'procedure_orders', $id, $batchId);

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
