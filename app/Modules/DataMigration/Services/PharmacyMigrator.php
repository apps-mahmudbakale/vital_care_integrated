<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pharmacy: pharmacy_patientprescriptionline → drug_requests (one per line).
 * Historical dispensing is recorded WITHOUT touching stock: no drug_batches
 * deductions and no stock_movements rows are created.
 */
class PharmacyMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    private const STATUS_MAP = [
        'pending' => 'pending',
        'packaged' => 'packaged',
        'done' => 'done',
        'cancelled' => 'cancelled',
    ];

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'pharmacy',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 1000);

        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $admissionMap = $this->mapTable('admissions_admission', 'admissions');
        $drugMap = $this->mapTable('pharmacy_drug', 'drugs');
        $genericMap = $this->mapTable('pharmacy_generic', 'drug_generics');
        $staffMap = $this->mapTable('auth_user', 'users');

        // Prescription headers (for visit/admission context per line).
        $headers = DB::connection('fmc_source')->table('pharmacy_patientprescription')
            ->get(['id', 'patient_id', 'visit_id', 'admission_id', 'create_uid_id', 'create_date'])
            ->keyBy('id');

        $this->source->chunk('pharmacy_patientprescriptionline', 'id', $chunk, $options['after_id'] ?? null, function ($row) use (&$stats, $batch, $patientMap, $visitMap, $admissionMap, $drugMap, $genericMap, $staffMap, $headers) {
            $stats['total']++;
            try {
                $status = $this->processLine($row, $batch->id, $patientMap, $visitMap, $admissionMap, $drugMap, $genericMap, $staffMap, $headers);
                $stats[$status] = ($stats[$status] ?? 0) + 1;
            } catch (\Throwable $e) {
                $stats['failed']++;
                $this->logError($batch->id, 'pharmacy', 'pharmacy_patientprescriptionline', (int) $row->id, $e->getMessage());
            }
        });

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    private function processLine(object $row, int $batchId, array $patientMap, array $visitMap, array $admissionMap, array $drugMap, array $genericMap, array $staffMap, $headers): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('pharmacy_patientprescriptionline', $srcId, 'drug_requests')) {
            return 'skipped';
        }

        $header = $headers[$row->patient_prescription_id] ?? null;
        if (! $header) {
            return 'skipped';
        }

        $patientId = $patientMap[$header->patient_id] ?? null;
        if (! $patientId) {
            return 'skipped';
        }

        $drugId = $row->drug_id ? ($drugMap[$row->drug_id] ?? null) : null;
        $genericId = $row->generic_id ? ($genericMap[$row->generic_id] ?? null) : null;
        if (! $drugId && ! $genericId) {
            return 'skipped'; // drug master not migrated
        }

        $checkInId = $header->visit_id ? ($visitMap[$header->visit_id] ?? null) : null;
        $status = self::STATUS_MAP[strtolower((string) $row->status)] ?? 'pending';

        $notes = [];
        if ($row->collected_by) {
            $notes[] = 'Collected by: '.$row->collected_by;
        }
        if ($row->batch_id) {
            $notes[] = 'Source batch id: '.$row->batch_id;
        }
        if ($row->cancellation_reason) {
            $notes[] = 'Cancellation: '.$row->cancellation_reason;
        }

        $quantity = max(1, (int) ($row->quantity ?? 1));
        $fulfilled = in_array($status, ['done'], true) ? $quantity : 0;

        $id = (int) DB::connection('fmc_target')->table('drug_requests')->insertGetId([
            'queue_entry_id' => null,
            'branch_id' => 1,
            'patient_id' => $patientId,
            'drug_id' => $drugId,
            'quantity' => $quantity,
            'fulfilled_quantity' => $fulfilled,
            'dosage' => $row->dose ? Str::limit((string) $row->dose, 250, '') : null,
            'instruction' => null,
            'frequency' => $row->frequency ? Str::limit((string) $row->frequency, 120, '') : null,
            'duration' => $row->duration !== null ? (int) $row->duration : null,
            'duration_unit' => $row->duration_type ? Str::limit((string) $row->duration_type, 30, '') : null,
            'notes' => $notes ? Str::limit(implode(' | ', $notes), 2000, '') : ($row->comment ? Str::limit((string) $row->comment, 2000, '') : null),
            'status' => $status,
            'collected_at' => $status === 'done' ? SourceTime::dt($row->last_update ?: $row->create_date) : null,
            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
            'bill_ref' => 'FMC-RX-'.$srcId,
            'store_id' => null,
            'check_in_id' => $checkInId,
            'generic_id' => $genericId,
            'created_at' => SourceTime::dt($row->create_date) ?: now(),
            'updated_at' => SourceTime::dt($row->last_update ?: $row->create_date) ?: now(),
        ]);

        $this->resolver->markMapped('pharmacy_patientprescriptionline', $srcId, 'drug_requests', $id, $batchId);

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
