<?php

namespace App\Console\Commands;

use App\Modules\DataMigration\Services\SourceTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Re-resolve staff author columns on rows migrated before the staff
 * reference step had run (auth_user → users mapping was still empty, so
 * user_id / *_by columns fell back to the default user).
 *
 * For every (source_table → target_table) record mapping, the source row's
 * author column(s) are translated through the staff map and the target
 * column is updated. Idempotent — safe to re-run.
 */
class FmcRepairAuthors extends Command
{
    protected $signature = 'fmc:repair-authors {--chunk=1000 : Source rows per batch}';

    protected $description = 'Repair staff author columns on migrated FMC Kumo records';

    /** [source_table, target_table, target_column, [source author columns in priority order]] */
    private const SPECS = [
        ['main_appointment', 'appointments', 'created_by', ['create_uid_id']],
        ['main_consultationnote', 'progress_reports', 'user_id', ['create_uid_id']],
        ['admissions_progressnote', 'progress_reports', 'user_id', ['create_uid']],
        ['main_patienteducation', 'progress_reports', 'user_id', ['create_uid_id']],
        ['admissions_taskdata', 'nursing_notes', 'user_id', ['create_user_id']],
        ['main_patientdiagnosis', 'diagnoses', 'user_id', ['create_uid_id']],
        ['main_patientvital', 'vital_readings', 'user_id', ['create_uid_id', 'edit_user_id']],
        ['main_patientallergy', 'allergies', 'user_id', ['create_user_id']],
        ['admissions_admission', 'admissions', 'consultant_id', ['create_uid']],
        ['admissions_admission', 'admissions', 'discharged_by', ['discharge_user_id']],
        ['lab_patientlab', 'lab_requests', 'user_id', ['create_uid_id']],
        ['lab_labresult', 'lab_results', 'user_id', ['create_user_id']],
        ['lab_labresult', 'lab_results', 'approved_by', ['approve_user_id']],
        ['pharmacy_patientprescriptionline', 'drug_requests', 'user_id', ['create_uid_id']],
    ];

    public function handle(): int
    {
        $target = 'fmc_target';
        $source = 'fmc_source';
        $chunk = (int) $this->option('chunk');

        $staffMap = DB::connection($target)->table('migration_record_mapping')
            ->where('source_system', 'fmc_kumo')
            ->where('source_table', 'auth_user')
            ->where('target_table', 'users')
            ->where('status', 'migrated')
            ->pluck('target_record_id', 'source_record_id')
            ->map(fn ($v) => (int) $v)->all();

        $this->info('Staff map entries: '.count($staffMap));

        foreach (self::SPECS as [$srcTable, $dstTable, $dstCol, $srcCols]) {
            // Skip specs whose target column does not exist.
            $hasCol = collect(DB::connection($target)->select("SHOW COLUMNS FROM `{$dstTable}`"))
                ->contains(fn ($c) => $c->Field === $dstCol);
            if (! $hasCol) {
                $this->warn("  {$srcTable} → {$dstTable}.{$dstCol}: column missing, skipped");
                continue;
            }

            // src id → target id
            $pairs = DB::connection($target)->table('migration_record_mapping')
                ->where('source_system', 'fmc_kumo')
                ->where('source_table', $srcTable)
                ->where('target_table', $dstTable)
                ->where('status', 'migrated')
                ->pluck('target_record_id', 'source_record_id')
                ->map(fn ($v) => (int) $v)->all();

            if (! $pairs) {
                continue;
            }

            // Verify the source table/columns exist.
            $srcColsExist = collect(DB::connection($source)->select(
                'SELECT column_name FROM information_schema.columns WHERE table_name = ?', [$srcTable]
            ))->pluck('column_name')->all();
            $useCols = array_values(array_intersect($srcCols, $srcColsExist));
            if (! $useCols) {
                $this->warn("  {$srcTable}: no usable author columns, skipped");
                continue;
            }

            // target_id → resolved user id
            $updates = [];
            DB::connection($source)->table($srcTable)
                ->select(array_merge(['id'], $useCols))
                ->orderBy('id')
                ->chunk($chunk, function ($rows) use (&$updates, $pairs, $staffMap, $useCols) {
                    foreach ($rows as $row) {
                        $srcId = (int) $row->id;
                        if (! isset($pairs[$srcId])) {
                            continue;
                        }
                        foreach ($useCols as $col) {
                            $uid = $row->{$col} ?? null;
                            if ($uid && isset($staffMap[$uid])) {
                                $updates[$pairs[$srcId]] = (int) $staffMap[$uid];
                                break;
                            }
                        }
                    }
                });

            // Group target ids by resolved user and update in batches.
            $byUser = [];
            foreach ($updates as $targetId => $userId) {
                $byUser[$userId][] = $targetId;
            }

            $changed = 0;
            foreach ($byUser as $userId => $ids) {
                foreach (array_chunk($ids, 500) as $idChunk) {
                    $changed += DB::connection($target)->table($dstTable)
                        ->whereIn('id', $idChunk)
                        ->where(function ($q) use ($dstCol, $userId) {
                            $q->whereNull($dstCol)->orWhere($dstCol, '!=', $userId);
                        })
                        ->update([$dstCol => $userId]);
                }
            }

            $this->line(sprintf('  %-38s → %-18s.%-14s mapped=%d resolved=%d updated=%d',
                $srcTable, $dstTable, $dstCol, count($pairs), count($updates), $changed));
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
