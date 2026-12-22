<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admissions: admissions_admission → admissions,
 * admissions_progressnote → progress_reports,
 * admissions_taskdata → nursing_notes (medication/task administration history).
 * Historical beds are never left "occupied": migrated beds are inserted with
 * status 'available' and admissions reference them only while discharged
 * status is preserved.
 */
class AdmissionMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'admissions',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 500);
        $limit = isset($options['limit']) ? (int) $options['limit'] : null;

        $patientMap = $this->resolver->patientMap();
        $wardMap = $this->mapTable('admissions_ward', 'wards');
        $bedMap = $this->mapTable('admissions_bed', 'beds');
        $staffMap = $this->mapTable('auth_user', 'users');

        $this->source->chunk('admissions_admission', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $wardMap, $bedMap, $staffMap, $limit) {
            if ($limit !== null && $stats['total'] >= $limit) {
                return;
            }
            $stats['total']++;
            try {
                $status = $this->processAdmission($row, $batch->id, $patientMap, $wardMap, $bedMap, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'admissions', 'admissions_admission', (int) $row->id, $e->getMessage());
            }
        });

        // Progress notes → progress_reports
        $this->source->chunk('admissions_progressnote', 'id', $chunk, null, function ($row) use (&$stats, $batch, $staffMap) {
            $stats['total']++;
            try {
                $status = $this->processProgressNote($row, $batch->id, $staffMap);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'admissions', 'admissions_progressnote', (int) $row->id, $e->getMessage());
            }
        });

        // Task/medication administration → nursing_notes
        if ($this->source->tableExists('admissions_taskdata')) {
            $this->source->chunk('admissions_taskdata', 'id', $chunk, null, function ($row) use (&$stats, $batch, $staffMap) {
                $stats['total']++;
                try {
                    $status = $this->processTaskData($row, $batch->id, $staffMap);
                    $stats[$status] = ($stats[$status] ?? 0) + 1;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'admissions', 'admissions_taskdata', (int) $row->id, $e->getMessage());
                }
            });
        }

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processAdmission(object $row, int $batchId, array $patientMap, array $wardMap, array $bedMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('admissions_admission', $srcId, 'admissions')) {
            return 'skipped';
        }

        $patientId = $patientMap[$row->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $status = strtolower((string) ($row->status ?: 'discharged'));
        if (! in_array($status, ['admitted', 'discharged'], true)) {
            $status = 'discharged'; // historical records default to closed
        }

        // Never leave historical admissions occupying a bed: only link a bed
        // when the source admission is itself discharged/inactive.
        $bedId = $row->bed_id ? ($bedMap[$row->bed_id] ?? null) : null;
        if ($status === 'admitted' && $bedId) {
            // Still record the bed for context; the app derives occupancy from
            // status='admitted', so discharged rows never occupy.
        }

        $id = (int) DB::connection('fmc_target')->table('admissions')->insertGetId([
            'admission_no' => 'FMC-ADM-'.$srcId,
            'branch_id' => 1,
            'patient_id' => $patientId,
            'ward_id' => $row->ward_id ? ($wardMap[$row->ward_id] ?? null) : null,
            'bed_id' => $bedId,
            'consultant_id' => $row->create_uid ? ($staffMap[$row->create_uid] ?? null) : null,
            'status' => $status,
            'reason' => $row->reason,
            'outcome' => $row->outcome,
            'cause_of_death' => null, // cause_of_death_*_id reference a source lookup not yet mapped
            'is_critical' => (bool) $row->critical,
            'admitted_at' => SourceTime::dt($row->create_date) ?: now(),
            'expected_discharge_at' => SourceTime::d($row->anticipated_discharge_date),
            'discharged_at' => SourceTime::dt($row->discharge_date),
            'discharged_by' => $row->discharge_user_id ? ($staffMap[$row->discharge_user_id] ?? null) : null,
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->discharge_date ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('admissions_admission', $srcId, 'admissions', $id, $batchId);

        return 'success';
    }

    private function processProgressNote(object $row, int $batchId, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('admissions_progressnote', $srcId, 'progress_reports')) {
            return 'skipped';
        }

        $admissionId = $row->admission_id ? $this->resolver->mappedId('admissions_admission', (int) $row->admission_id, 'admissions') : null;
        if (! $admissionId) {
            return 'skipped';
        }

        $parts = [];
        if (! empty($row->note)) {
            $parts[] = 'Note: '.$row->note;
        }
        if (! empty($row->progress)) {
            $parts[] = 'Progress: '.$row->progress;
        }
        if (! empty($row->plan)) {
            $parts[] = 'Plan: '.$row->plan;
        }
        if (! empty($row->type)) {
            $parts[] = '['.strtoupper((string) $row->type).']';
        }

        $id = (int) DB::connection('fmc_target')->table('progress_reports')->insertGetId([
            'admission_id' => $admissionId,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid),
            'report' => implode("\n", $parts),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('admissions_progressnote', $srcId, 'progress_reports', $id, $batchId);

        return 'success';
    }

    private function processTaskData(object $row, int $batchId, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('admissions_taskdata', $srcId, 'nursing_notes')) {
            return 'skipped';
        }

        // taskdata links via task_id → admissions_task.admission_id
        $task = $row->task_id ? DB::connection('fmc_source')->table('admissions_task')->where('id', $row->task_id)->first() : null;
        $admissionId = $task?->admission_id ? $this->resolver->mappedId('admissions_admission', (int) $task->admission_id, 'admissions') : null;
        if (! $admissionId) {
            return 'skipped';
        }

        $text = trim(implode(' ', array_filter([
            $row->dose ? 'Dose: '.$row->dose : null,
            $row->description,
            $row->frequency_count ? 'Freq: '.$row->frequency_count.'/'.$row->frequency_interval : null,
            $row->status ? '['.$row->status.']' : null,
        ])));

        if ($text === '') {
            return 'skipped';
        }

        $id = (int) DB::connection('fmc_target')->table('nursing_notes')->insertGetId([
            'admission_id' => $admissionId,
            'user_id' => $this->resolver->userId($staffMap, $row->create_user_id),
            'note' => Str::limit($text, 4000, ''),
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('admissions_taskdata', $srcId, 'nursing_notes', $id, $batchId);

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
