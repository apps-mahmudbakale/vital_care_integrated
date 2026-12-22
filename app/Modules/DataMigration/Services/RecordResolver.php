<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationPatientMapping;
use App\Modules\DataMigration\Models\MigrationRecordMapping;
use Illuminate\Support\Facades\DB;

/**
 * Resolves source foreign keys to migrated target ids via the mapping tables.
 */
class RecordResolver
{
    public function __construct(private SourceInspector $source) {}

    /** Target patient id for a source main_patient id (null if unmapped/review). */
    public function patientId(int $sourcePatientId): ?int
    {
        $mapping = MigrationPatientMapping::where('source_system', 'fmc_kumo')
            ->where('source_patient_id', $sourcePatientId)
            ->whereIn('status', ['matched', 'created'])
            ->first();

        return $mapping?->target_patient_id ? (int) $mapping->target_patient_id : null;
    }

    /** All migrated patient ids keyed by source id. */
    public function patientMap(): array
    {
        return MigrationPatientMapping::where('source_system', 'fmc_kumo')
            ->whereIn('status', ['matched', 'created'])
            ->pluck('target_patient_id', 'source_patient_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Target id previously written for a source record, or null. */
    public function mappedId(string $sourceTable, int $sourceId, ?string $targetTable = null): ?int
    {
        $query = MigrationRecordMapping::where('source_system', 'fmc_kumo')
            ->where('source_table', $sourceTable)
            ->where('source_record_id', $sourceId)
            ->where('status', 'migrated');
        if ($targetTable) {
            $query->where('target_table', $targetTable);
        }

        $id = $query->value('target_record_id');

        return $id ? (int) $id : null;
    }

    public function markMapped(string $sourceTable, int $sourceId, string $targetTable, ?int $targetId, ?int $batchId = null, string $status = 'migrated'): void
    {
        MigrationRecordMapping::updateOrCreate(
            [
                'source_system' => 'fmc_kumo',
                'source_table' => $sourceTable,
                'source_record_id' => $sourceId,
            ],
            [
                'target_table' => $targetTable,
                'target_record_id' => $targetId,
                'migration_batch_id' => $batchId,
                'status' => $status,
            ]
        );
    }

    /** Source auth_user id → target users.id (staff mapping). */
    public function staffUserId(int $authUserId): ?int
    {
        return $this->mappedId('auth_user', $authUserId, 'users');
    }

    private ?int $fallbackUserId = null;
    private bool $fallbackResolved = false;

    /**
     * Target user id used when the source author cannot be resolved.
     * Most migrated tables have NOT NULL user_id; historical rows whose
     * author is unknown are attributed to this user (FMC_MIGRATION_USER_ID
     * env override, defaults to the lowest users.id).
     */
    public function fallbackUserId(): ?int
    {
        if (! $this->fallbackResolved) {
            $this->fallbackResolved = true;
            $this->fallbackUserId = (int) (env('FMC_MIGRATION_USER_ID')
                ?: DB::connection('fmc_target')->table('users')->orderBy('id')->value('id')) ?: null;
        }

        return $this->fallbackUserId;
    }

    /** First mapped staff id from the candidate source user ids, else fallback. */
    public function userId(array $staffMap, mixed ...$sourceUserIds): ?int
    {
        foreach ($sourceUserIds as $srcId) {
            if ($srcId && isset($staffMap[$srcId])) {
                return (int) $staffMap[$srcId];
            }
        }

        return $this->fallbackUserId();
    }

    /** Find-or-create a lookup row by name in a target table. Returns id or null. */
    public function lookupId(string $table, string $name, array $extra = []): ?int
    {
        if ($name === '') {
            return null;
        }

        $existing = DB::connection('fmc_target')->table($table)->where('name', $name)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::connection('fmc_target')->table($table)->insertGetId(array_merge([
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ], $extra));
    }

    public function targetCount(string $table): int
    {
        return DB::connection('fmc_target')->table($table)->count();
    }
}
