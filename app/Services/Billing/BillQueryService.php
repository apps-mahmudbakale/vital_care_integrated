<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\HmoPlan;
use App\Models\PaymentMethod;
use App\Models\SponsorPaymentAllocation;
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
                default => $query->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID]),
            };
        } elseif (!in_array($mode, [self::MODE_DEBTORS, self::MODE_INVOICED], true)) {
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                if ($filters['status'] === 'unpaid') {
                    $query->whereIn('status', [Billing::STATUS_UNPAID, Billing::STATUS_PARTIALLY_PAID]);
                } else {
                    $query->where('status', $filters['status']);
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
     */
    public function planSummary(?int $planId = null): array
    {
        $rows = Billing::query()
            ->insurance()
            ->approved()
            ->when($planId, fn ($q) => $q->where('plan_id', $planId))
            ->selectRaw('plan_id, COUNT(*) as bills, SUM(covered_amount) as covered, SUM(payable_amount) as payable')
            ->groupBy('plan_id')
            ->get();

        $allocated = SponsorPaymentAllocation::query()
            ->join('billings', 'billings.id', '=', 'sponsor_payment_allocations.billing_id')
            ->when($planId, fn ($q) => $q->where('billings.plan_id', $planId))
            ->selectRaw('billings.plan_id, SUM(sponsor_payment_allocations.amount) as paid')
            ->groupBy('billings.plan_id')
            ->pluck('paid', 'plan_id');

        $plans = HmoPlan::insurance()->get()->keyBy('id');

        return $rows->map(function ($row) use ($allocated, $plans) {
            $paid = round((float) ($allocated[$row->plan_id] ?? 0), 2);

            return [
                'plan_id' => $row->plan_id,
                'plan' => $plans[$row->plan_id] ?? null,
                'bills' => (int) $row->bills,
                'covered' => round((float) $row->covered, 2),
                'payable' => round((float) $row->payable, 2),
                'paid' => $paid,
                'balance' => max(0, round((float) $row->covered - $paid, 2)),
            ];
        })->all();
    }

    /**
     * Rows, filters and options for the Bills tab of a patient or admission profile.
     */
    public function profileData(string $mode, array $filters, callable $actionBuilder, int $perPage = 25): array
    {
        $billings = $this->filter($this->base($mode), $filters, $mode)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'mode' => $mode,
            'filters' => $filters,
            'billings' => $billings,
            'billActions' => array_merge([
                'mode' => $mode,
                'total' => round($this->filter($this->base($mode), $filters, $mode)->get()
                    ->sum(fn (Billing $b) => $b->outstanding()), 2),
                'plans' => $this->plans(),
                'categories' => $this->categories(),
            ], $actionBuilder()),
        ];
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
}
