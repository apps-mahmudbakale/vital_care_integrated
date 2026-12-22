<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Small source modules without a dedicated migrator:
 *  - antenatal_*        → antenatal_enrollments / antenatal_notes
 *  - main_patienteducation → rich_texts on the visit check-in / progress_reports on admission
 *  - main_patientdocument  → patient_documents (metadata only; files are not in the dump)
 *  - consumables_patientconsumable → consumable_requests (no stock movements)
 *  - admissions_attentionlist → nursing_notes (no dedicated target table)
 *  - procedures_patientprocedure_diagnoses / procedures_consent → procedure_notes
 *
 * Source `historical*` snapshot tables are audit duplicates of the live
 * tables (verified: every historical id exists in the live table) and are
 * intentionally not migrated as separate records.
 */
class ExtrasMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'extras',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 500);

        $patientMap = $this->resolver->patientMap();
        $visitMap = $this->mapTable('main_patientvisit', 'check_ins');
        $admissionMap = $this->mapTable('admissions_admission', 'admissions');
        $staffMap = $this->mapTable('auth_user', 'users');
        $procedureMap = $this->mapTable('procedures_patientprocedure', 'procedure_orders');
        $icdName = DB::connection('fmc_target')->table('icd10s')->pluck('name', 'id')->all();
        $icdMap = $this->mapTable('main_diagnosis', 'icd10s');
        $docTypeNames = $this->source->tableExists('main_documenttype')
            ? $this->source->pluck('main_documenttype', 'name')->all()
            : [];

        $gravidaNames = $this->source->tableExists('antenatal_gravida')
            ? $this->source->pluck('antenatal_gravida', 'name')->all() : [];
        $parityNames = $this->source->tableExists('antenatal_parity')
            ? $this->source->pluck('antenatal_parity', 'name')->all() : [];
        // antenatal_packages (target) — find-or-create by name; id map keyed by source id.
        $packageMap = [];
        if ($this->source->tableExists('antenatal_package')) {
            foreach ($this->source->rows('antenatal_package') as $pkg) {
                $name = trim((string) ($pkg->name ?? ''));
                if ($name === '') {
                    continue;
                }
                $targetId = DB::connection('fmc_target')->table('antenatal_packages')->where('name', $name)->value('id')
                    ?: DB::connection('fmc_target')->table('antenatal_packages')->insertGetId([
                        'name' => Str::limit($name, 250, ''),
                        'price' => 0,
                        'status' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                $packageMap[(int) $pkg->id] = (int) $targetId;
            }
        }
        $fallbackPackageId = (int) (DB::connection('fmc_target')->table('antenatal_packages')->orderBy('id')->value('id') ?? 0);

        // consumables_consumable → consumables (by name)
        $consumableMap = [];
        if ($this->source->tableExists('consumables_consumable')) {
            $targetConsumables = DB::connection('fmc_target')->table('consumables')
                ->pluck('id', 'name')->map(fn ($v) => (int) $v)->all();
            $this->source->chunk('consumables_consumable', 'id', 100, null, function ($row) use (&$consumableMap, $targetConsumables) {
                $name = trim((string) ($row->name ?? ''));
                if ($name === '' || ! isset($targetConsumables[$name])) {
                    return;
                }
                $consumableMap[(int) $row->id] = $targetConsumables[$name];
            });
        }

        // --- Antenatal ---
        $enrolmentMap = [];
        if ($this->source->tableExists('antenatal_enrolment')) {
            $this->source->chunk('antenatal_enrolment', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $staffMap, $gravidaNames, $parityNames, $packageMap, $fallbackPackageId) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('antenatal_enrolment', $srcId, 'antenatal_enrollments')) {
                        $stats['skipped']++;
                        return;
                    }
                    $patientId = $patientMap[$row->patient_id] ?? null;
                    if (! $patientId) {
                        $stats['skipped']++;
                        return;
                    }
                    // Target gravida/parity are ints; source names look like "Primi gravida (G2)".
                    $gravidaName = $row->gravida_id ? ($gravidaNames[$row->gravida_id] ?? null) : null;
                    $parityName = $row->parity_id ? ($parityNames[$row->parity_id] ?? null) : null;
                    $gravida = $gravidaName && preg_match('/G(\d+)/i', $gravidaName, $m) ? (int) $m[1] : null;
                    $parity = $parityName && preg_match('/P(\d+)/i', $parityName, $m) ? (int) $m[1] : null;

                    $id = (int) DB::connection('fmc_target')->table('antenatal_enrollments')->insertGetId([
                        'enrollment_no' => 'FMC-ANC-'.$srcId,
                        'branch_id' => 1,
                        'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id, $row->close_user_id),
                        'patient_id' => $patientId,
                        'created_by_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'completed_by_id' => $row->close_user_id ? ($staffMap[$row->close_user_id] ?? null) : null,
                        'antenatal_package_id' => ($row->package_id ? ($packageMap[$row->package_id] ?? null) : null) ?: $fallbackPackageId,
                        'bill_ref' => null,
                        'lmp' => ($d = SourceTime::dt($row->lmp_date)) ? substr($d, 0, 10) : null,
                        'gravida' => $gravida,
                        'parity' => $parity,
                        'current_pregnancy' => $row->current_pregnancy !== null && $row->current_pregnancy !== '' ? (string) $row->current_pregnancy : null,
                        'alive' => $row->alive !== null ? (int) $row->alive : null,
                        'miscarriage' => $row->abortions !== null ? (int) $row->abortions : null,
                        'indication' => $row->indication,
                        'start_date' => ($d = SourceTime::dt($row->create_date)) ? substr($d, 0, 10) : now()->toDateString(),
                        'is_active' => (bool) $row->active,
                        'completed_at' => SourceTime::dt($row->close_date),
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_by_id' => null,
                    ]);
                    $this->resolver->markMapped('antenatal_enrolment', $srcId, 'antenatal_enrollments', $id, $batch->id);
                    $enrolmentMap[$srcId] = $id;
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'antenatal_enrolment', $srcId, $e->getMessage());
                }
            });
        }

        if ($this->source->tableExists('antenatal_note')) {
            $this->source->chunk('antenatal_note', 'id', $chunk, null, function ($row) use (&$stats, $batch, $staffMap, $enrolmentMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('antenatal_note', $srcId, 'antenatal_notes')) {
                        $stats['skipped']++;
                        return;
                    }
                    $enrolmentId = $enrolmentMap[$row->antenatal_id] ?? null;
                    if (! $enrolmentId) {
                        $stats['skipped']++;
                        return;
                    }
                    $id = (int) DB::connection('fmc_target')->table('antenatal_notes')->insertGetId([
                        'antenatal_enrollment_id' => $enrolmentId,
                        'antenatal_visit_id' => null,
                        'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'note' => $row->complaint || $row->plan
                            ? trim(($row->complaint ? 'Complaint: '.$row->complaint : '').($row->complaint && $row->plan ? ' | ' : '').($row->plan ? 'Plan: '.$row->plan : ''))
                            : null,
                        'complaint' => $row->complaint,
                        'plan' => $row->plan,
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                        'created_by_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'updated_by_id' => null,
                    ]);
                    $this->resolver->markMapped('antenatal_note', $srcId, 'antenatal_notes', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'antenatal_note', $srcId, $e->getMessage());
                }
            });
        }

        // --- Patient education → rich_texts (visit) / progress_reports (admission) ---
        if ($this->source->tableExists('main_patienteducation')) {
            $this->source->chunk('main_patienteducation', 'id', $chunk, null, function ($row) use (&$stats, $batch, $visitMap, $admissionMap, $staffMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('main_patienteducation', $srcId, 'rich_texts')
                        || $this->resolver->mappedId('main_patienteducation', $srcId, 'progress_reports')) {
                        $stats['skipped']++;
                        return;
                    }
                    $body = '<div>'.nl2br(e('[Patient education] '.(string) $row->text)).'</div>';

                    if ($row->visit_id && isset($visitMap[$row->visit_id])) {
                        // rich_texts is unique per (record, field) — append.
                        $rt = DB::connection('fmc_target')->table('rich_texts')
                            ->where('record_type', \App\Models\CheckIn::class)
                            ->where('record_id', $visitMap[$row->visit_id])
                            ->where('field', 'patient_education')->first();
                        if ($rt) {
                            DB::connection('fmc_target')->table('rich_texts')->where('id', $rt->id)
                                ->update(['body' => $rt->body.$body, 'updated_at' => now()]);
                            $rtId = (int) $rt->id;
                        } else {
                            $rtId = (int) DB::connection('fmc_target')->table('rich_texts')->insertGetId([
                                'record_type' => \App\Models\CheckIn::class,
                                'record_id' => $visitMap[$row->visit_id],
                                'field' => 'patient_education',
                                'body' => $body,
                                'created_at' => SourceTime::dt($row->create_date) ?: now(),
                                'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                            ]);
                        }
                        $this->resolver->markMapped('main_patienteducation', $srcId, 'rich_texts', $rtId, $batch->id);
                    } elseif ($row->admission_id && isset($admissionMap[$row->admission_id])) {
                        $id = (int) DB::connection('fmc_target')->table('progress_reports')->insertGetId([
                            'admission_id' => $admissionMap[$row->admission_id],
                            'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                            'report' => '[PATIENT EDUCATION] '.(string) $row->text,
                            'created_at' => SourceTime::dt($row->create_date) ?: now(),
                            'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                        ]);
                        $this->resolver->markMapped('main_patienteducation', $srcId, 'progress_reports', $id, $batch->id);
                    } else {
                        $stats['skipped']++;
                        return;
                    }
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'main_patienteducation', $srcId, $e->getMessage());
                }
            });
        }

        // --- Patient documents (metadata only; binary files are not in the dump) ---
        if ($this->source->tableExists('main_patientdocument')) {
            $this->source->chunk('main_patientdocument', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $staffMap, $docTypeNames) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('main_patientdocument', $srcId, 'patient_documents')) {
                        $stats['skipped']++;
                        return;
                    }
                    $patientId = $patientMap[$row->patient_id] ?? null;
                    if (! $patientId) {
                        $stats['skipped']++;
                        return;
                    }
                    $docType = $row->type_id ? ($docTypeNames[$row->type_id] ?? null) : null;
                    $id = (int) DB::connection('fmc_target')->table('patient_documents')->insertGetId([
                        'patient_id' => $patientId,
                        'title' => Str::limit($docType ?: 'Migrated document', 250, ''),
                        'document_type' => $docType ? Str::limit($docType, 120, '') : 'other',
                        'file_path' => $row->file ? 'fmc-kumo-source:'.$row->file : null,
                        'notes' => 'Migrated from FMC Kumo document #'.$srcId.' — file content not included in database dump',
                        'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                    ]);
                    $this->resolver->markMapped('main_patientdocument', $srcId, 'patient_documents', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'main_patientdocument', $srcId, $e->getMessage());
                }
            });
        }

        // --- Consumables (historical use; no stock movements) ---
        if ($this->source->tableExists('consumables_patientconsumable')) {
            $this->source->chunk('consumables_patientconsumable', 'id', $chunk, null, function ($row) use (&$stats, $batch, $patientMap, $staffMap, $consumableMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('consumables_patientconsumable', $srcId, 'consumable_requests')) {
                        $stats['skipped']++;
                        return;
                    }
                    $patientId = $patientMap[$row->patient_id] ?? null;
                    $consumableId = $consumableMap[$row->consumable_id] ?? null;
                    if (! $patientId || ! $consumableId) {
                        $stats['skipped']++;
                        return;
                    }
                    $status = match (strtolower((string) $row->status)) {
                        'done', 'dispensed', 'collected' => 'done',
                        'cancelled' => 'cancelled',
                        default => 'pending',
                    };
                    $id = (int) DB::connection('fmc_target')->table('consumable_requests')->insertGetId([
                        'queue_entry_id' => null,
                        'branch_id' => 1,
                        'patient_id' => $patientId,
                        'consumable_id' => $consumableId,
                        'quantity' => max(1, (int) ($row->quantity ?? 1)),
                        'status' => $status,
                        'bill_ref' => 'FMC-CON-'.$srcId,
                        'user_id' => $this->resolver->userId($staffMap, $row->create_uid_id),
                        'store_id' => null,
                        'check_in_id' => null,
                        'notes' => implode(' | ', array_filter([
                            $row->comment,
                            $row->cancellation_reason ? 'Cancellation: '.$row->cancellation_reason : null,
                            $row->batch_id ? 'Source batch: '.$row->batch_id : null,
                        ])) ?: null,
                        'procedure_order_id' => null,
                        'dialysis_session_id' => null,
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                    ]);
                    $this->resolver->markMapped('consumables_patientconsumable', $srcId, 'consumable_requests', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'consumables_patientconsumable', $srcId, $e->getMessage());
                }
            });
        }

        // --- Admission attention list → nursing_notes ---
        if ($this->source->tableExists('admissions_attentionlist')) {
            $this->source->chunk('admissions_attentionlist', 'id', $chunk, null, function ($row) use (&$stats, $batch, $admissionMap, $staffMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('admissions_attentionlist', $srcId, 'nursing_notes')) {
                        $stats['skipped']++;
                        return;
                    }
                    $admissionId = $admissionMap[$row->admission_id] ?? null;
                    if (! $admissionId) {
                        $stats['skipped']++;
                        return;
                    }
                    $id = (int) DB::connection('fmc_target')->table('nursing_notes')->insertGetId([
                        'admission_id' => $admissionId,
                        'user_id' => $this->resolver->userId($staffMap, $row->create_user_id, $row->read_user_id),
                        'note' => '[Attention list] '.(string) $row->comment,
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->read_date ?: $row->create_date) ?: now(),
                    ]);
                    $this->resolver->markMapped('admissions_attentionlist', $srcId, 'nursing_notes', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'admissions_attentionlist', $srcId, $e->getMessage());
                }
            });
        }

        // --- Procedure diagnoses + consent → procedure_notes ---
        if ($this->source->tableExists('procedures_patientprocedure_diagnoses')) {
            $this->source->chunk('procedures_patientprocedure_diagnoses', 'id', $chunk, null, function ($row) use (&$stats, $batch, $procedureMap, $icdMap, $icdName, $staffMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('procedures_patientprocedure_diagnoses', $srcId, 'procedure_notes')) {
                        $stats['skipped']++;
                        return;
                    }
                    $orderId = $procedureMap[$row->patientprocedure_id] ?? null;
                    $icdTarget = $row->diagnosis_id ? ($icdMap[$row->diagnosis_id] ?? null) : null;
                    $dxName = $icdTarget ? ($icdName[$icdTarget] ?? null) : null;
                    if (! $orderId || ! $dxName) {
                        $stats['skipped']++;
                        return;
                    }
                    $id = (int) DB::connection('fmc_target')->table('procedure_notes')->insertGetId([
                        'procedure_order_id' => $orderId,
                        'user_id' => $this->resolver->fallbackUserId(),
                        'note' => '[Linked diagnosis] '.$dxName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->resolver->markMapped('procedures_patientprocedure_diagnoses', $srcId, 'procedure_notes', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'procedures_patientprocedure_diagnoses', $srcId, $e->getMessage());
                }
            });
        }

        if ($this->source->tableExists('procedures_consent')) {
            $this->source->chunk('procedures_consent', 'id', $chunk, null, function ($row) use (&$stats, $batch, $procedureMap, $staffMap) {
                $stats['total']++;
                $srcId = (int) $row->id;
                try {
                    if ($this->resolver->mappedId('procedures_consent', $srcId, 'procedure_notes')) {
                        $stats['skipped']++;
                        return;
                    }
                    $orderId = $procedureMap[$row->patient_procedure_id] ?? null;
                    if (! $orderId) {
                        $stats['skipped']++;
                        return;
                    }
                    $note = '[Consent] '.($row->signature ? 'Signed' : 'Recorded')
                        .($row->witness_name ? ' | Witness: '.$row->witness_name.($row->witness_relationship ? ' ('.$row->witness_relationship.')' : '') : '');
                    $id = (int) DB::connection('fmc_target')->table('procedure_notes')->insertGetId([
                        'procedure_order_id' => $orderId,
                        'user_id' => $this->resolver->userId($staffMap, $row->create_user_id),
                        'note' => Str::limit($note, 2000, ''),
                        'created_at' => SourceTime::dt($row->create_date) ?: now(),
                        'updated_at' => SourceTime::dt($row->create_date) ?: now(),
                    ]);
                    $this->resolver->markMapped('procedures_consent', $srcId, 'procedure_notes', $id, $batch->id);
                    $stats['success']++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $this->logError($batch->id, 'extras', 'procedures_consent', $srcId, $e->getMessage());
                }
            });
        }

        $this->finishBatch($batch, $stats);

        return $batch;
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
