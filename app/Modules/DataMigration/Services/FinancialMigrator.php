<?php

namespace App\Modules\DataMigration\Services;

use App\Modules\DataMigration\Models\MigrationBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Financial: main_bill is the authoritative ledger.
 *
 * Semantics discovered in the source data:
 *  - bill_type='credit' rows are CHARGES (positive amount, narration,
 *    service_id → main_serviceitem). `paid` flag = settled.
 *  - bill_type='debit' rows are PAYMENTS (negative amount,
 *    payment_method_id, value_paid, date_paid). Linked to the charge via
 *    main_bill_lines_paid_for (from_bill=debit → to_bill=credit).
 *  - bill_type='refund' rows are refunds.
 *
 * Targets: credit → billings, debit → payments, refund → refund_requests.
 * No rows are posted to live cashbooks; historical payments only populate
 * the payments table against migrated billings.
 */
class FinancialMigrator
{
    public function __construct(
        private SourceInspector $source,
        private RecordResolver $resolver,
    ) {}

    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'financial',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $stats = $this->tally();
        $chunk = (int) ($options['chunk'] ?? 1000);
        $limit = isset($options['limit']) ? (int) $options['limit'] : null;

        $patientMap = $this->resolver->patientMap();
        $staffMap = $this->mapTable('auth_user', 'users');
        $serviceItemMap = $this->buildServiceItemMap();
        $paymentMethodMap = $this->mapTable('main_paymentmethod', 'payment_methods');
        // payments.payment_method is a varchar label, not an FK — resolve names.
        $pmNames = DB::connection('fmc_target')->table('payment_methods')
            ->whereIn('id', array_values($paymentMethodMap) ?: [0])->pluck('name', 'id')->all();
        $paymentMethodNames = [];
        foreach ($paymentMethodMap as $srcId => $targetId) {
            $paymentMethodNames[$srcId] = $pmNames[$targetId] ?? null;
        }
        $planMap = $this->mapTable('main_plan', 'hmo_plans');

        // debit bill id → credit bill id (payment → charge allocation)
        $paymentLinks = DB::connection('fmc_source')->table('main_bill_lines_paid_for')
            ->join('main_bill as d', 'main_bill_lines_paid_for.from_bill_id', '=', 'd.id')
            ->join('main_bill as c', 'main_bill_lines_paid_for.to_bill_id', '=', 'c.id')
            ->where('d.bill_type', 'debit')->where('c.bill_type', 'credit')
            ->pluck('main_bill_lines_paid_for.to_bill_id', 'main_bill_lines_paid_for.from_bill_id')
            ->map(fn ($v) => (int) $v)->all();

        DB::connection('fmc_source')->table('main_bill')
            ->chunkById($chunk, function ($block) use (&$stats, $batch, $patientMap, $staffMap, $serviceItemMap, $paymentMethodNames, $planMap, $paymentLinks, $limit) {
                foreach ($block as $row) {
                    if ($limit !== null && $stats['total'] >= $limit) {
                        return false;
                    }
                    $stats['total']++;
                    try {
                        $type = strtolower((string) $row->bill_type);
                        $status = match ($type) {
                            'credit' => $this->processCharge($row, $batch->id, $patientMap, $staffMap, $serviceItemMap, $planMap),
                            'debit' => $this->processPayment($row, $batch->id, $patientMap, $staffMap, $paymentMethodNames, $paymentLinks),
                            'refund' => $this->processRefund($row, $batch->id, $patientMap, $staffMap),
                            default => 'skipped',
                        };
                        $stats[$status] = ($stats[$status] ?? 0) + 1;
                    } catch (\Throwable $e) {
                        $stats['failed']++;
                        $this->logError($batch->id, 'financial', 'main_bill', (int) $row->id, $e->getMessage());
                    }
                }

                return true;
            }, 'id');

        $this->finishBatch($batch, $stats);

        return $batch;
    }

    /** credit bill → billings charge row */
    private function processCharge(object $row, int $batchId, array $patientMap, array $staffMap, array $serviceItemMap, array $planMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_bill', $srcId, 'billings')) {
            return 'skipped';
        }

        if (! $row->active) {
            // inactive/voided source rows → mark as void billing for audit trail
        }

        $patientId = $row->patient_id ? ($patientMap[$row->patient_id] ?? null) : null;
        if (! $patientId) {
            return 'skipped';
        }

        [$service, $serviceItemId] = $this->serviceLabel($row, $serviceItemMap);
        $amount = abs((float) $row->amount);
        $isPaid = (bool) $row->paid;

        // value_to_pay may hold the authoritative charge amount on some rows.
        $charge = $row->value_to_pay !== null ? abs((float) $row->value_to_pay) : $amount;
        if ($charge <= 0) {
            $charge = $amount;
        }

        $id = (int) DB::connection('fmc_target')->table('billings')->insertGetId([
            'branch_id' => 1,
            'service' => Str::limit($service, 250, ''),
            'service_id' => $serviceItemId ?? 0,
            'service_item_id' => $serviceItemId,
            'user_id' => $patientId, // patients.id — current charge convention
            'quantity' => max(1, (int) ($row->quantity ?: 1)),
            'amount' => $charge,
            'gross_amount' => $charge,
            'covered_amount' => 0,
            'payable_amount' => $charge,
            'written_off_amount' => 0,
            'is_insurance_bill' => (bool) ($row->is_capitation || $row->payer_id),
            'auth_code' => $row->auth_code,
            'is_approved' => (bool) $row->is_approved,
            'is_transferred' => (bool) $row->is_transferred,
            'transferred_at' => $row->is_transferred ? SourceTime::dt($row->date_last_modified) : null,
            'cancelled_reason' => $row->narration && stripos((string) $row->narration, 'cancel') !== false ? Str::limit((string) $row->narration, 250, '') : null,
            'bill_ref' => 'FMC-BILL-'.$srcId,
            'admission_id' => null, // patientbedcharge etc. not yet linked
            'payer_id' => null,
            'plan_id' => $row->patientpackagesubscription_id ? null : null,
            'status' => $isPaid ? 'paid' : 'unpaid',
            'created_at' => SourceTime::dt($row->date) ?: now(),
            'updated_at' => SourceTime::dt($row->date_last_modified ?: $row->date) ?: now(),
        ]);

        $this->resolver->markMapped('main_bill', $srcId, 'billings', $id, $batchId);

        return 'success';
    }

    /** debit bill → payments row against the linked credit billing */
    private function processPayment(object $row, int $batchId, array $patientMap, array $staffMap, array $paymentMethodNames, array $paymentLinks): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_bill', $srcId, 'payments')) {
            return 'skipped';
        }

        $creditBillId = $paymentLinks[$srcId] ?? null;
        $billingId = $creditBillId ? $this->resolver->mappedId('main_bill', $creditBillId, 'billings') : null;

        $patientId = $row->patient_id ? ($patientMap[$row->patient_id] ?? null) : null;
        if (! $patientId && ! $billingId) {
            return 'skipped'; // cannot attribute the payment at all
        }
        if (! $patientId && $billingId) {
            $patientId = (int) DB::connection('fmc_target')->table('billings')->where('id', $billingId)->value('user_id');
        }

        $amount = abs((float) ($row->value_paid ?? $row->amount));
        if ($amount <= 0) {
            $amount = abs((float) $row->amount);
        }
        if ($amount <= 0) {
            return 'skipped';
        }

        $methodName = $row->payment_method_id ? ($paymentMethodNames[$row->payment_method_id] ?? null) : null;

        $id = (int) DB::connection('fmc_target')->table('payments')->insertGetId([
            'billing_id' => $billingId,
            'bill_ref' => 'FMC-PAY-'.$srcId,
            'cashpoint_id' => null,
            'paid_by' => 'patient',
            'plan_id' => null,
            'payment_method' => $methodName ? Str::limit($methodName, 250, '') : null,
            'paying_amount' => $amount,
            'user_id' => $this->resolver->userId($staffMap, $row->generator_id),
            'notes' => $row->payment_reference ? 'Ref: '.$row->payment_reference : ($row->narration ?: null),
            'created_at' => SourceTime::dt($row->date_paid ?: $row->date) ?: now(),
            'updated_at' => SourceTime::dt($row->date_last_modified ?: $row->date) ?: now(),
        ]);

        $this->resolver->markMapped('main_bill', $srcId, 'payments', $id, $batchId);

        return 'success';
    }

    /** refund bill → refund_requests (requires a wallet row per patient) */
    private function processRefund(object $row, int $batchId, array $patientMap, array $staffMap): string
    {
        $srcId = (int) $row->id;
        if ($this->resolver->mappedId('main_bill', $srcId, 'refund_requests')) {
            return 'skipped';
        }

        $patientId = $row->patient_id ? ($patientMap[$row->patient_id] ?? null) : null;
        if (! $patientId) {
            return 'skipped';
        }

        $walletId = $this->ensureWallet($patientId);
        if (! $walletId) {
            return 'skipped';
        }

        $id = (int) DB::connection('fmc_target')->table('refund_requests')->insertGetId([
            'patient_id' => $patientId,
            'wallet_id' => $walletId,
            'amount' => abs((float) $row->amount),
            'status' => 'approved',
            'notes' => 'Migrated from FMC Kumo bill #'.$srcId.($row->narration ? ' — '.$row->narration : ''),
            'requested_by' => $row->generator_id ? ($staffMap[$row->generator_id] ?? null) : null,
            'approved_by' => $row->generator_id ? ($staffMap[$row->generator_id] ?? null) : null,
            'resolved_at' => SourceTime::dt($row->date_paid ?: $row->date),
            'branch_id' => 1,
            'created_at' => SourceTime::dt($row->date) ?: now(),
            'updated_at' => SourceTime::dt($row->date_last_modified ?: $row->date) ?: now(),
        ]);

        $this->resolver->markMapped('main_bill', $srcId, 'refund_requests', $id, $batchId);

        return 'success';
    }

    /** service label "category:description" from main_serviceitem */
    private function serviceLabel(object $row, array $serviceItemMap): array
    {
        $itemId = $row->service_id ? ($serviceItemMap[$row->service_id] ?? null) : null;
        if ($itemId) {
            $item = DB::connection('fmc_target')->table('service_items')->where('id', $itemId)->first();
            if ($item) {
                return [$item->category.':'.$item->description, $itemId];
            }
        }

        // Fallback: narration as the description under a generic category.
        $desc = $row->narration ? trim((string) $row->narration) : 'Miscellaneous charge';
        // Guess category from the polymorphic link columns.
        $category = 'miscellaneous';
        foreach ([
            'patientlab_id' => 'laboratory', 'patientscan_id' => 'radiology',
            'patientprescription_id' => 'pharmacy', 'patientprocedure_id' => 'procedures',
            'patientbedcharge_id' => 'bed', 'patientvisit_id' => 'consultation',
            'patientdialysis_id' => 'dialysis', 'patientconsumable_id' => 'consumables',
            'patientantenatal_id' => 'antenatal', 'patientvaccine_id' => 'vaccination',
            'patientwellness_id' => 'wellness', 'patientmedicalreport_id' => 'medicalreport',
        ] as $col => $cat) {
            if (! empty($row->{$col})) {
                $category = $cat;
                break;
            }
        }

        return [Str::limit($category.':'.$desc, 250, ''), null];
    }

    /** main_serviceitem (id → description/category) → service_items by description */
    private function buildServiceItemMap(): array
    {
        $map = [];
        if (! $this->source->tableExists('main_serviceitem')) {
            return $map;
        }

        $targetItems = DB::connection('fmc_target')->table('service_items')
            ->get(['id', 'description'])->keyBy(fn ($i) => mb_strtolower(trim($i->description)));

        $this->source->chunk('main_serviceitem', 'id', 1000, null, function ($row) use (&$map, $targetItems) {
            $desc = trim((string) ($row->description ?? ''));
            if ($desc === '') {
                return;
            }
            $match = $targetItems[mb_strtolower($desc)] ?? null;
            if ($match) {
                $map[(int) $row->id] = (int) $match->id;
            }
        });

        return $map;
    }

    private function ensureWallet(int $patientId): ?int
    {
        $existing = DB::connection('fmc_target')->table('wallet')->where('patient_id', $patientId)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::connection('fmc_target')->table('wallet')->insertGetId([
            'patient_id' => $patientId,
            'balance' => 0,
            'credit_limit' => 0,
            'credit_used' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
