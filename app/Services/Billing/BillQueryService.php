<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\PaymentMethod;
use App\Models\SponsorPayment;
use App\Models\SponsorPaymentAllocation;
use App\Models\Wallet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class BillQueryService
{
    public const MODE_INSURANCE = 'insurance';
    public const MODE_REVIEW = 'review';
    public const MODE_PATIENT = 'patient';
    public const MODE_ADMISSION = 'admission';
    public const MODE_DEBTORS = 'debtors';
    public const MODE_INVOICED = 'invoiced';
    public const MODE_PATIENT_PROFILE = 'profile';
    public const MODE_ADMISSION_PROFILE = 'admission_profile';

    public function base(string $mode): Builder
    {
        $query = Billing::query()->with(['patient.user', 'plan', 'admission']);

        return match ($mode) {
            // Approved insurance lines still owed by the sponsor (and the patient's share on them).
            self::MODE_INSURANCE => $query->insurance()->approved()->unsettled(),
            // Lines the biller held back for a human to look at before the sponsor sees them.
            self::MODE_REVIEW => $query->awaitingReview(),
            // Everything not fully paid, for one patient.
            self::MODE_PATIENT => $query->unsettled(),
            // Everything for one admission, paid or not.
            self::MODE_ADMISSION => $query->unsettled(),
            self::MODE_PATIENT_PROFILE, self::MODE_ADMISSION_PROFILE => $query,
            self::MODE_DEBTORS => $query->insurance()->approved()->unsettled(),
            self::MODE_INVOICED => $query->whereHas('invoiceLines'),
            default => $query,
        };
    }

    public function filter(Builder $query, array $filters, string $mode): Builder
    {
        $query = $this->applySearch($query, $filters['search'] ?? null);

        if (!empty($filters['plan_id'])) {
            $query->where('plan_id', $filters['plan_id']);
        }

        if (!empty($filters['payer_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('payer_id', $filters['payer_id'])
                    ->orWhere('user_id', $filters['payer_id']);
            });
        }

        if (!empty($filters['patient_id'])) {
            $query->where('user_id', $filters['patient_id']);
        }

        if (!empty($filters['admission_id'])) {
            $query->where('admission_id', $filters['admission_id']);
        }

        if (!empty($filters['category'])) {
            $query->whereRaw('LOWER(service) LIKE ?', [strtolower($filters['category']) . ':%']);
        }

        if ($mode === self::MODE_PATIENT_PROFILE || $mode === self::MODE_ADMISSION_PROFILE) {
            // Profile tabs default to what still needs attention unless a status is chosen.
            match ($filters['status'] ?? null) {
                'paid' => $query->where('status', Billing::STATUS_PAID),
                'void' => $query->where('status', Billing::STATUS_VOID),
                'unpaid' => $query->whereIn('status', [Billing::STATUS_UNPAID, Billing::STATUS_PARTIALLY_PAID]),
                'all' => $query,
                // Default hides settled self-pay history, but keeps insurance-settled
                // bills visible so transferred/covered charges still show on the ledger.
                default => $query->where(function ($q) {
                    $q->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID])
                        ->orWhere(fn ($q2) => $q2->where('status', Billing::STATUS_PAID)
                            ->where('is_insurance_bill', true));
                }),
            };
        } elseif (!in_array($mode, [self::MODE_DEBTORS, self::MODE_INVOICED], true)) {
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                if ($filters['status'] === 'unpaid') {
                    $query->whereIn('status', [Billing::STATUS_UNPAID, Billing::STATUS_PARTIALLY_PAID]);
                } else {
                    $query->where('status', $filters['status']);
                }
            }
        }

        if (!empty($filters['type'])) {
            match ($filters['type']) {
                'insurance' => $query->where('is_insurance_bill', true),
                'self_pay' => $query->where(function ($q) {
                    $q->where('is_insurance_bill', false)
                        ->orWhereNull('is_insurance_bill');
                }),
                default => $query,
            };
        }

        // Payer: 'self' = patient-paid lines, anything else is an HMO plan id.
        if (!empty($filters['payer'])) {
            if ($filters['payer'] === 'self') {
                $query->where(function ($q) {
                    $q->where('is_insurance_bill', false)
                        ->orWhereNull('is_insurance_bill');
                });
            } else {
                $query->where('plan_id', $filters['payer']);
            }
        }

        if (!empty($filters['start'])) {
            $query->whereDate('created_at', '>=', $filters['start']);
        }

        if (!empty($filters['stop'])) {
            $query->whereDate('created_at', '<=', $filters['stop']);
        }

        return $query;
    }

    private function applySearch(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('service', 'like', "%{$search}%")
                ->orWhere('bill_ref', 'like', "%{$search}%")
                ->orWhereHas('patient', function ($patient) use ($search) {
                    $patient->where('hospital_no', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('firstname', 'like', "%{$search}%")
                                ->orWhere('lastname', 'like', "%{$search}%");
                        });
                });
        });
    }

    public function paginate(string $mode, array $filters, int $perPage = 50): LengthAwarePaginator
    {
        $query = $this->filter($this->base($mode), $filters, $mode);

        $query = match ($filters['sort'] ?? null) {
            'amount_asc' => $query->orderBy('payable_amount')->orderBy('id'),
            'amount_desc' => $query->orderByDesc('payable_amount')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $rows = $query->paginate($perPage)->withQueryString();
        $this->attachCoveredPending($rows);

        return $rows;
    }

    /**
     * insured share already recovered from sponsor receipts, keyed by bill
     */
    private function attachCoveredPending($rows): void
    {
        $ids = collect($rows->items())->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $allocated = SponsorPaymentAllocation::query()
            ->whereIn('billing_id', $ids)
            ->selectRaw('billing_id, SUM(amount) as total')
            ->groupBy('billing_id')
            ->pluck('total', 'billing_id');

        collect($rows->items())->each(function (Billing $bill) use ($allocated) {
            $bill->setAttribute('sponsor_settled', round((float) ($allocated[$bill->id] ?? 0), 2));
        });
    }

    /**
     * Plan-level totals for the debtors screen and header figures.
     *
     * The sponsor balance is netted at plan level, the way cynox_health does it:
     * every receipt (including capitation) reduces what the plan owes, whether
     * or not it was matched to individual bills. Allocations remain on the
     * receipt for auditing, but they are not the balance source.
     */
    public function planSummary(?int $planId = null): array
    {
        $rows = Billing::query()
            ->insurance()
            ->approved()
            ->whereNotIn('status', [Billing::STATUS_VOID])
            ->when($planId, fn ($q) => $q->where('plan_id', $planId))
            ->selectRaw('plan_id, COUNT(*) as bills, SUM(covered_amount) as covered, SUM(payable_amount) as payable')
            ->groupBy('plan_id')
            ->get();

        $received = SponsorPayment::query()
            ->when($planId, fn ($q) => $q->where('plan_id', $planId))
            ->selectRaw('plan_id, SUM(amount) as received')
            ->groupBy('plan_id')
            ->pluck('received', 'plan_id');

        $plans = HmoPlan::insurance()->get()->keyBy('id');

        return $rows->map(function ($row) use ($received, $plans) {
            $paid = round((float) ($received[$row->plan_id] ?? 0), 2);

            return [
                'plan_id' => $row->plan_id,
                'plan' => $plans[$row->plan_id] ?? null,
                'bills' => (int) $row->bills,
                'covered' => round((float) $row->covered, 2),
                'payable' => round((float) $row->payable, 2),
                'paid' => $paid,
                // A negative balance is a sponsor credit, like Cynox's Plan.balance.
                'balance' => round((float) $row->covered - $paid, 2),
            ];
        })->all();
    }

    /**
     * Private (self-pay) patient debtors, like cynox_health's self_paying_debtors.
     *
     * Cynox groups signed non-insurance bills by patient and keeps patients whose
     * balance is positive. Here the patient payable share is already netted by
     * Billing::outstanding(), so we group those outstanding amounts by patient.
     * Both the current patient-id charge key and the legacy user-id key are
     * resolved so older bills still appear.
     */
    public function privateDebtors(array $filters = [], int $perPage = 20, ?\Illuminate\Support\Collection &$debtorPatients = null): LengthAwarePaginator
    {
        $bills = Billing::query()
            ->unsettled()
            ->where(function ($query) {
                $query->where('is_insurance_bill', false)
                    ->orWhereNull('is_insurance_bill');
            })
            ->with('payments')
            ->get();

        $chargeKeys = $bills->pluck('user_id')->filter()->unique()->all();

        $patients = Patient::query()
            ->with(['user', 'hmoPlan'])
            ->whereIn('id', $chargeKeys)
            ->orWhereIn('user_id', $chargeKeys)
            ->get()
            ->keyBy(fn (Patient $patient) => $patient->id);

        $legacyPatients = $patients->keyBy(fn (Patient $patient) => $patient->user_id);

        $groups = [];

        foreach ($bills as $bill) {
            // New charges use patients.id; older rows used patients.user_id.
            $patient = $patients->get($bill->user_id)
                ?? $legacyPatients->get($bill->user_id);

            if (!$patient) {
                continue;
            }

            if (!empty($filters['patient_id']) && (int) $filters['patient_id'] !== $patient->id) {
                continue;
            }

            if (!empty($filters['branch_id']) && (int) $filters['branch_id'] !== (int) $patient->branch_id) {
                continue;
            }

            if (!empty($filters['plan_id']) && (int) $filters['plan_id'] !== (int) $patient->hmo_plan_id) {
                continue;
            }

            $outstanding = $bill->outstanding();

            if ($outstanding <= 0) {
                continue;
            }

            $key = $patient->id;

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'patient' => $patient,
                    'outstanding' => 0.0,
                    'billIds' => [],
                ];
            }

            $groups[$key]['outstanding'] += $outstanding;
            $groups[$key]['billIds'][] = $bill->id;
        }

        $debtors = collect($groups)
            ->map(function (array $group) {
                $debtor = new \stdClass();
                $debtor->patient = $group['patient'];
                $debtor->plan = $group['patient']->hmoPlan;
                $debtor->outstanding_amount = round($group['outstanding'], 2);
                $debtor->payment_url = route('app.billing.payment_form', ['ref' => 'bulk'])
                    . '?items=' . implode(',', $group['billIds']);

                return $debtor;
            })
            ->sortByDesc('outstanding_amount')
            ->values();

        $debtorPatients = $debtors
            ->pluck('patient')
            ->unique('id')
            ->sortBy(fn (Patient $patient) => strtolower(trim(
                ($patient->user->firstname ?? '') . ' ' . ($patient->user->lastname ?? '')
            )))
            ->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, $perPage);

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $debtors->forPage($page, $perPage)->all(),
            $debtors->count(),
            $perPage,
            $page,
            [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
                'query' => array_diff_key($filters, ['page' => true]),
            ],
        );
    }

    /**
     * Patient wallet credits and sponsor plan credits.
     *
     * Cynox's self_paying_creditors uses the patient's negative temp_balance.
     * Our patient credit equivalent is a positive wallet balance. Plan credits
     * are the inverse of the sponsor debtors rule: a negative planSummary()
     * balance means receipts exceed the covered bills.
     */
    public function creditors(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $branchId = $filters['branch_id'] ?? null;
        $patientId = $filters['patient_id'] ?? null;
        $planId = $filters['plan_id'] ?? null;

        $patientRows = Wallet::query()
            ->with(['patient.user', 'patient.hmoPlan'])
            ->where('balance', '>', 0)
            ->get()
            ->filter(function (Wallet $wallet) use ($branchId, $patientId, $planId) {
                $patient = $wallet->patient;

                if (!$patient) {
                    return false;
                }

                if ($branchId && (int) $branchId !== (int) $patient->branch_id) {
                    return false;
                }

                if ($patientId && (int) $patientId !== $patient->id) {
                    return false;
                }

                if ($planId && (int) $planId !== (int) $patient->hmo_plan_id) {
                    return false;
                }

                return true;
            })
            ->map(function (Wallet $wallet) {
                $row = new \stdClass();
                $row->type = 'patient';
                $row->patient = $wallet->patient;
                $row->plan = $wallet->patient->hmoPlan;
                $row->wallet = $wallet;
                $row->credit_amount = round((float) $wallet->balance, 2);
                $row->profile_url = route('app.patients.show', $wallet->patient);
                $row->statement_url = '';

                return $row;
            });

        $planRows = collect($this->planSummary())
            ->filter(function (array $summary) use ($branchId, $patientId, $planId) {
                if (($summary['balance'] ?? 0) >= 0) {
                    return false;
                }

                // Plans are not branch-specific; branch/patient filters are for patient wallets only.
                if ($branchId || $patientId) {
                    return false;
                }

                if ($planId && (int) $planId !== (int) $summary['plan_id']) {
                    return false;
                }

                return true;
            })
            ->map(function (array $summary) {
                $row = new \stdClass();
                $row->type = 'plan';
                $row->patient = null;
                $row->plan = $summary['plan'];
                $row->wallet = null;
                $row->credit_amount = round(abs((float) $summary['balance']), 2);
                $row->profile_url = '';
                $row->statement_url = route('app.billing.sponsors') . '#plan-' . $summary['plan_id'];

                return $row;
            });

        $creditors = $patientRows
            ->concat($planRows)
            ->sortByDesc('credit_amount')
            ->values();

        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, $perPage);

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $creditors->forPage($page, $perPage)->all(),
            $creditors->count(),
            $perPage,
            $page,
            [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
                'query' => array_diff_key($filters, ['page' => true]),
            ],
        );
    }

    /**
     * Rows, filters and options for the Bills tab of a patient or admission profile.
     *
     * The tab is a ledger: charge rows come from billings and payment/refund rows
     * from payments, merged and classified with the cynox_health transaction types
     * (credit, debit, reversal, refund, discount, insurance-credit, insurance-debit).
     */
    public function profileData(string $mode, array $filters, callable $actionBuilder, int $perPage = 25): array
    {
        $entries = $this->ledgerEntries($mode, $filters);

        $page = max(1, (int) ($filters['page'] ?? 1));
        $billings = new \Illuminate\Pagination\LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ],
        );

        return [
            'mode' => $mode,
            'filters' => $filters,
            'billings' => $billings,
            'billActions' => array_merge([
                'mode' => $mode,
                'total' => round($entries->where('kind', LedgerEntry::KIND_CHARGE)
                    ->sum(fn (LedgerEntry $e) => $e->outstanding), 2),
                'plans' => $this->plans(),
                'payers' => $this->profilePayers($mode, $filters),
                'categories' => $this->categories(),
            ], $actionBuilder()),
        ];
    }

    private const TXN_CHARGE_TYPES = ['credit', 'insurance-credit', 'reversal', 'discount'];
    private const TXN_PAYMENT_TYPES = ['debit', 'refund', 'insurance-debit'];

    private function typeIncludesCharges(?string $type): bool
    {
        return empty($type) || in_array($type, self::TXN_CHARGE_TYPES, true);
    }

    private function typeIncludesPayments(?string $type): bool
    {
        return empty($type) || in_array($type, self::TXN_PAYMENT_TYPES, true);
    }

    private function ledgerEntries(string $mode, array $filters)
    {
        $entries = collect();

        if ($this->typeIncludesCharges($filters['type'] ?? null)) {
            $entries = $entries->concat($this->chargeEntries($mode, $filters));
        }

        if ($this->typeIncludesPayments($filters['type'] ?? null)) {
            $entries = $entries->concat($this->paymentEntries($mode, $filters));
        }

        return $entries
            ->sortByDesc(fn (LedgerEntry $e) => $e->date?->getTimestamp() ?? 0)
            ->values();
    }

    private function chargeEntries(string $mode, array $filters)
    {
        $chargeFilters = $filters;
        $chargeFilters['type'] = null;
        $chargeFilters['status'] = 'all';

        $query = $this->filter($this->base($mode), $chargeFilters, $mode);

        $typeSelected = !empty($filters['type']);
        $status = $filters['status'] ?? '';

        if ($status === '' && !$typeSelected) {
            // Profile default: only what still needs attention.
            $query->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID]);
        } elseif ($status !== '' && $status !== 'all') {
            match ($status) {
                'paid' => $query->where('status', Billing::STATUS_PAID),
                'unpaid' => $query->whereIn('status', [Billing::STATUS_UNPAID, Billing::STATUS_PARTIALLY_PAID]),
                'void' => $query->where('status', Billing::STATUS_VOID),
                default => null,
            };
        }

        match ($filters['type'] ?? null) {
            'credit' => $query
                ->where(fn ($q) => $q->where('is_insurance_bill', false)->orWhereNull('is_insurance_bill'))
                ->where('status', '!=', Billing::STATUS_VOID),
            'insurance-credit' => $query
                ->where('is_insurance_bill', true)
                ->where('status', '!=', Billing::STATUS_VOID),
            'reversal' => $query->where('status', Billing::STATUS_VOID),
            'discount' => $query
                ->where('written_off_amount', '>', 0)
                ->where('status', '!=', Billing::STATUS_VOID),
            default => null,
        };

        return $query->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(fn (Billing $billing) => LedgerEntry::fromBilling($billing));
    }

    private function paymentEntries(string $mode, array $filters)
    {
        // Payments are settled transactions: hidden by the unpaid/void status
        // filters, and they carry no service category of their own.
        if (in_array($filters['status'] ?? '', ['unpaid', 'void'], true)
            || !empty($filters['category'])) {
            return collect();
        }

        $scope = Billing::query();
        $this->applyLedgerScope($scope, $filters);

        $billIds = (clone $scope)->pluck('id');
        $billRefs = (clone $scope)->whereNotNull('bill_ref')->pluck('bill_ref');

        if ($billIds->isEmpty() && $billRefs->isEmpty()) {
            return collect();
        }

        $query = \App\Models\Payment::with([
                'billing.plan',
                'billing.patient.user',
                'plan',
                'user',
                'cashPoint',
            ])
            ->where(function ($q) use ($billIds, $billRefs) {
                $q->whereIn('billing_id', $billIds)
                    ->orWhere(function ($q2) use ($billRefs) {
                        $q2->whereNull('billing_id')->whereIn('bill_ref', $billRefs);
                    });
            });

        match ($filters['type'] ?? null) {
            'debit' => $query->where('paying_amount', '>', 0)
                ->whereRaw('LOWER(COALESCE(payment_method, "")) != "refund"'),
            'refund' => $query->where(function ($q) {
                $q->where('paying_amount', '<', 0)
                    ->orWhereRaw('LOWER(COALESCE(payment_method, "")) = "refund"');
            }),
            'insurance-debit' => $query->where('paying_amount', '>', 0)
                ->whereHas('plan', fn ($plan) => $plan->where('is_insurance', true)),
            default => null,
        };

        if (!empty($filters['start'])) {
            $query->whereDate('created_at', '>=', $filters['start']);
        }

        if (!empty($filters['stop'])) {
            $query->whereDate('created_at', '<=', $filters['stop']);
        }

        $methodNames = PaymentMethod::query()->pluck('name', 'id')->all();

        return $query->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(fn (\App\Models\Payment $payment) => LedgerEntry::fromPayment($payment, $methodNames));
    }

    /**
     * Payer options for the profile Bills tab: only the payers that actually
     * appear on this patient/admission's charges — "Self Pay" plus each
     * insurance plan found on their billings.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function profilePayers(string $mode, array $filters): array
    {
        $scope = Billing::query()
            ->whereNotIn('status', [Billing::STATUS_VOID])
            ->select('is_insurance_bill', 'plan_id');

        if (!empty($filters['patient_id'])) {
            $scope->where('user_id', $filters['patient_id']);
        }

        if (!empty($filters['admission_id'])) {
            $scope->where('admission_id', $filters['admission_id']);
        }

        $rows = $scope->get();

        $payers = [];

        if ($rows->contains(fn (Billing $row) => !$row->is_insurance_bill)) {
            $payers[] = ['value' => 'self', 'label' => 'Self Pay'];
        }

        $planIds = $rows->where('is_insurance_bill', true)
            ->pluck('plan_id')
            ->filter()
            ->unique();

        foreach (HmoPlan::whereIn('id', $planIds)->orderBy('name')->get() as $plan) {
            $payers[] = ['value' => (string) $plan->id, 'label' => $plan->name];
        }

        return $payers;
    }

    /**
     * Billing-level filters shared by charge rows and the billing scope that
     * payment rows are matched through.
     */
    private function applyLedgerScope(Builder $query, array $filters): void
    {
        if (!empty($filters['plan_id'])) {
            $query->where('plan_id', $filters['plan_id']);
        }

        if (!empty($filters['payer_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('payer_id', $filters['payer_id'])
                    ->orWhere('user_id', $filters['payer_id']);
            });
        }

        if (!empty($filters['patient_id'])) {
            $query->where('user_id', $filters['patient_id']);
        }

        if (!empty($filters['admission_id'])) {
            $query->where('admission_id', $filters['admission_id']);
        }

        if (!empty($filters['payer'])) {
            if ($filters['payer'] === 'self') {
                $query->where(function ($q) {
                    $q->where('is_insurance_bill', false)
                        ->orWhereNull('is_insurance_bill');
                });
            } else {
                $query->where('plan_id', $filters['payer']);
            }
        }

        $this->applySearch($query, $filters['search'] ?? null);
    }

    public function plans()
    {
        return HmoPlan::insurance()->orderBy('name')->get();
    }

    public function paymentMethods()
    {
        return PaymentMethod::orderBy('name')->get();
    }

    public function categories(): array
    {
        return Billing::query()
            ->whereNotNull('service')
            ->distinct()
            ->pluck('service')
            ->filter(fn ($service) => str_contains($service, ':'))
            ->map(fn ($service) => strtolower(trim(explode(':', $service, 2)[0])))
            ->filter()
            ->unique()
            ->sort()
            ->map(fn ($c) => ['value' => $c, 'label' => ucfirst($c)])
            ->values()
            ->all();
    }

    public function totals(string $mode, array $filters): array
    {
        $rows = $this->filter($this->base($mode), $filters, $mode)->get();

        return [
            'count' => $rows->count(),
            'outstanding' => round($rows->sum(fn (Billing $b) => $b->outstanding()), 2),
            'covered' => round($rows->sum(fn (Billing $b) => (float) $b->covered_amount), 2),
        ];
    }


/**
 * Insurance services report.
 *
 * Returns all insurance billing records, whether approved, awaiting review,
 * paid, partially paid or unpaid.
 *
 * Filters:
 * - Insurance plan
 * - Patient
 * - Service category
 * - Date range
 * - Approval status
 * - Billing status
 * - Search by patient, hospital number, service or bill reference
 */
public function insuranceServicesReport(
    array $filters = [],
    int $perPage = 50
): array {
    $query = Billing::query()
        ->insurance()
        ->with([
            'patient.user',
            'plan',
            'admission',
            'serviceItem',
        ]);

    /*
    |--------------------------------------------------------------------------
    | Insurance plan filter
    |--------------------------------------------------------------------------
    */
    if (!empty($filters['plan_id'])) {
        $query->where('plan_id', $filters['plan_id']);
    }

    /*
    |--------------------------------------------------------------------------
    | Patient filter
    |--------------------------------------------------------------------------
    | Support both Patient ID and Patient user_id because the billing
    | relationship uses user_id as its foreign key.
    */
    if (!empty($filters['patient_id'])) {
        $patientId = $filters['patient_id'];

        $query->whereHas('patient', function ($patient) use ($patientId) {
            $patient->where('id', $patientId)
                ->orWhere('user_id', $patientId);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Service category filter
    |--------------------------------------------------------------------------
    | Assumes service is stored in the format category:description.
    */
    if (!empty($filters['category'])) {
        $query->whereRaw(
            'LOWER(service) LIKE ?',
            [strtolower($filters['category']) . ':%']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Date filters
    |--------------------------------------------------------------------------
    | Uses created_at because no separate service_date field was established
    | in the Billing model supplied.
    */
    if (!empty($filters['start'])) {
        $query->whereDate('created_at', '>=', $filters['start']);
    }

    if (!empty($filters['stop'])) {
        $query->whereDate('created_at', '<=', $filters['stop']);
    }

    /*
    |--------------------------------------------------------------------------
    | Approval filter
    |--------------------------------------------------------------------------
    */
    if (
        isset($filters['approval']) &&
        $filters['approval'] !== ''
    ) {
        $query->where(
            'is_approved',
            (bool) $filters['approval']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Billing status filter
    |--------------------------------------------------------------------------
    */
    if (
        !empty($filters['status']) &&
        $filters['status'] !== 'all'
    ) {
        $query->where('status', $filters['status']);
    }

    /*
    |--------------------------------------------------------------------------
    | Search filter
    |--------------------------------------------------------------------------
    */
    $search = trim((string) ($filters['search'] ?? ''));

    if ($search !== '') {
        $query->where(function ($q) use ($search) {
            $q->where('service', 'like', "%{$search}%")
                ->orWhere('bill_ref', 'like', "%{$search}%")
                ->orWhereHas('patient', function ($patient) use ($search) {
                    $patient->where('hospital_no', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('firstname', 'like', "%{$search}%")
                                ->orWhere('lastname', 'like', "%{$search}%");
                        });
                });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Summary calculations
    |--------------------------------------------------------------------------
    | Clone the filtered query so summary calculations do not interfere
    | with the paginated records.
    */
    $summary = (clone $query)
        ->selectRaw("
            COUNT(*) AS total_services,
            COALESCE(SUM(quantity), 0) AS total_quantity,
            COALESCE(
                SUM(COALESCE(gross_amount, amount, 0)),
                0
            ) AS gross_amount,
            COALESCE(SUM(covered_amount), 0) AS covered_amount,
            COALESCE(
                SUM(COALESCE(payable_amount, amount, 0)),
                0
            ) AS patient_share
        ")
        ->first();

    /*
    |--------------------------------------------------------------------------
    | Paginated records
    |--------------------------------------------------------------------------
    */
    $billings = $query
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->paginate($perPage)
        ->withQueryString();

    return [
        'billings' => $billings,

        'summary' => [
            'total_services' => (int) ($summary->total_services ?? 0),

            'total_quantity' => (float) ($summary->total_quantity ?? 0),

            'gross_amount' => round(
                (float) ($summary->gross_amount ?? 0),
                2
            ),

            'covered_amount' => round(
                (float) ($summary->covered_amount ?? 0),
                2
            ),

            'patient_share' => round(
                (float) ($summary->patient_share ?? 0),
                2
            ),
        ],
    ];
}

}
