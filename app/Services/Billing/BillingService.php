<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BillingService
{
    public function defaultPlan(): ?HmoPlan
    {
        return HmoPlan::where('is_default', true)->first()
            ?? HmoPlan::where('is_insurance', false)->orderBy('id')->first();
    }

    public function activePlanFor(?Patient $patient): ?HmoPlan
    {
        if ($patient && $patient->hmo_plan_id) {
            $plan = $patient->relationLoaded('hmoPlan') ? $patient->hmoPlan : $patient->hmoPlan()->first();

            if ($plan && $this->planIsValidFor($plan, $patient)) {
                return $plan;
            }
        }

        return $this->defaultPlan();
    }

    public function planIsValidFor(HmoPlan $plan, Patient $patient): bool
    {
        if (!$plan->is_insurance) {
            return true;
        }

        $from = $patient->plan_valid_from?->copy()->startOfDay();
        if ($from && $from->isFuture()) {
            return false;
        }

        if (!$patient->plan_valid_to) {
            return true;
        }

        return $patient->plan_valid_to->copy()->endOfDay()->isFuture();
    }

    public function billingMode(): string
    {
        $branchId = session('active_branch_id');

        if ($branchId) {
            $branchMode = \App\Models\BranchSettings::where('branch_id', $branchId)->value('billing_mode');

            if ($branchMode) {
                return $branchMode;
            }
        }

        return (string) (app(\App\Settings\SystemSettings::class)->billing_mode ?: 'pre_paid');
    }

    /**
     * Price a serviceable model for a patient, applying the patient's active plan tariff and co-pay.
     */
    public function priceFor(Model $serviceable, ?Patient $patient = null, int $qty = 1, array $options = []): PriceBreakdown
    {
        $item = $this->serviceItemFor($serviceable);
        $plan = $options['plan'] ?? $this->activePlanFor($patient);

        if (!$item || !$plan) {
            return PriceBreakdown::selfPay($this->basePrice($serviceable, $options) * $qty, $item?->id);
        }

        return $this->breakdownForPlan($item, $plan, $qty, $options);
    }

    public function breakdownForPlan(ServiceItem $item, HmoPlan $plan, int $qty = 1, array $options = []): PriceBreakdown
    {
        $cost = ServiceItemCost::coveredFor($item, $plan);

        if (!$cost) {
            $selfPayCost = ServiceItemCost::coveredFor($item, $this->defaultPlan());
            $gross = $selfPayCost
                ? $this->componentPrice($selfPayCost, $options, $item->serviceable) * $qty
                : $this->basePrice($item->serviceable, $options) * $qty;

            return new PriceBreakdown(
                gross: round($gross, 2),
                covered: 0.0,
                payable: round($gross, 2),
                coPay: 100,
                planId: $plan->id,
                coveredByPlan: false,
                serviceItemId: $item->id,
            );
        }

        $gross = $this->componentPrice($cost, $options, $item->serviceable) * $qty;
        $coPay = (int) $cost->co_pay;
        $payable = round($gross * $coPay / 100, 2);

        return new PriceBreakdown(
            gross: round($gross, 2),
            covered: round($gross - $payable, 2),
            payable: $payable,
            coPay: $coPay,
            planId: $plan->id,
            coveredByPlan: true,
            serviceItemId: $item->id,
        );
    }

    protected function componentPrice(ServiceItemCost $cost, array $options, ?Model $serviceable = null): float
    {
        // Cost columns come back as strings ('0.00' is truthy in PHP), so
        // compare numerically — a zero component means "not set", not "free".
        if ($options['nursing'] ?? false) {
            return (float) $cost->other ?: (float) $cost->price;
        }

        if ($options['follow_up'] ?? false) {
            $followUp = (float) $cost->follow_up;
            if ($followUp > 0) {
                return $followUp;
            }
            if ($serviceable && ($serviceable->follow_up_price ?? null) !== null) {
                return (float) $serviceable->follow_up_price;
            }

            return (float) $cost->price;
        }

        return (float) $cost->price;
    }

    protected function basePrice(?Model $serviceable, array $options = []): float
    {
        if ($serviceable && ($options['follow_up'] ?? false) && isset($serviceable->follow_up_price)) {
            return (float) $serviceable->follow_up_price;
        }

        return (float) ($serviceable->price ?? 0);
    }

    /**
     * The plan's nursing component for a bed, or 0 when the plan leaves it unset.
     * Unlike the generic price path this never falls back to the full bed rate.
     */
    public function nursingFeeFor(Model $bed, ?Patient $patient): float
    {
        $item = $this->serviceItemFor($bed);
        $plan = $this->activePlanFor($patient);

        if (!$item || !$plan) {
            return 0.0;
        }

        $cost = ServiceItemCost::coveredFor($item, $plan);

        return $cost ? (float) $cost->other : 0.0;
    }

    public function serviceItemFor(?Model $serviceable): ?ServiceItem
    {
        if (!$serviceable) {
            return null;
        }

        if ($serviceable instanceof ServiceItem) {
            return $serviceable;
        }

        return ServiceItem::where('serviceable_type', $serviceable->getMorphClass())
            ->where('serviceable_id', $serviceable->getKey())
            ->first();
    }

    /**
     * Create the charge line for a serviceable. Single entry point for every billing path.
     */
    public function createCharge(
        Model $serviceable,
        string $category,
        string $billRef,
        Patient $patient,
        int $qty = 1,
        array $options = []
    ): Billing {
        $breakdown = $options['breakdown'] ?? $this->priceFor($serviceable, $patient, $qty, $options);

        return Billing::create([
            'service'           => $category . ':' . ($serviceable->name ?? $options['label'] ?? ''),
            'service_id'        => $serviceable->getKey(),
            'service_item_id'   => $breakdown->serviceItemId,
            'user_id'           => $patient->id,
            'quantity'          => $qty,
            'amount'            => $breakdown->payable,
            'gross_amount'      => $breakdown->gross,
            'covered_amount'    => $breakdown->covered,
            'payable_amount'    => $breakdown->payable,
            'co_pay_snapshot'   => $breakdown->coPay,
            'is_insurance_bill' => $breakdown->anyCovered(),
            'payer_id'          => $patient->id,
            'plan_id'           => $breakdown->planId,
            'admission_id'      => $options['admission_id'] ?? null,
            'bill_ref'          => $billRef,
            'status'            => $breakdown->fullyCovered() ? Billing::STATUS_PAID : Billing::STATUS_UNPAID,
            'branch_id'         => $options['branch_id'] ?? $patient->branch_id ?? session('active_branch_id'),
        ]);
    }

    /**
     * True when the consultation fee raised at check-in for this appointment
     * has been paid in full. A missing charge is not treated as paid here:
     * check-in always raises one when the appointment has a specialty.
     */
    public function consultationPaidForAppointment(int $appointmentId): bool
    {
        if ($this->billingMode() === 'post_paid') {
            return true;
        }

        $bills = Billing::where('service', 'like', 'consultation:%')
            ->where('bill_ref', 'like', 'CONSULT-' . $appointmentId . '-%')
            ->get();

        return $bills->isNotEmpty()
            && $bills->every(fn (Billing $bill) => $bill->isSettled());
    }

    /**
     * True when the patient owes nothing more for this bill reference.
     */
    public function isSettled(string $billRef, ?string $category = null): bool
    {
        if ($this->billingMode() === 'post_paid') {
            return true;
        }

        $query = Billing::where('bill_ref', $billRef);

        if ($category !== null) {
            // Service prefixes have been written in both cases ("pharmacy:" / "Pharmacy:").
            $query->whereRaw('LOWER(service) LIKE ?', [strtolower($category) . ':%']);
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return true;
        }

        return $rows->every(fn (Billing $row) => $row->isSettled());
    }

    public function paidTotal(Billing $billing): float
    {
        return (float) Payment::where('billing_id', $billing->id)->sum('paying_amount');
    }

    public function outstandingFor(Billing $billing): float
    {
        $payable = $billing->payable_amount !== null ? (float) $billing->payable_amount : (float) $billing->amount;

        return max(0, round($payable - $this->paidTotal($billing), 2));
    }

    /**
     * Record a patient payment against a charge and refresh its status.
     */
    public function settle(Billing $billing, float $amount, string $method = 'Cash', array $attrs = []): ?Payment
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($billing, $amount, $method, $attrs) {
            $payment = Payment::create(array_merge([
                'billing_id'     => $billing->id,
                'bill_ref'       => $billing->bill_ref,
                'paid_by'        => 'patient',
                'payment_method' => $method,
                'cashpoint_id'   => $attrs['cashpoint_id'] ?? null,
                'paying_amount'  => $amount,
                'user_id'        => $attrs['user_id'] ?? Auth::id(),
                'notes'          => $attrs['notes'] ?? null,
            ], array_intersect_key($attrs, array_flip(['cashpoint_id', 'user_id', 'notes', 'paid_by', 'plan_id']))));

            $paid = $this->paidTotal($billing);
            $payable = $billing->payable_amount !== null ? (float) $billing->payable_amount : (float) $billing->amount;

            $billing->update([
                'status' => $paid + 0.001 >= $payable
                    ? Billing::STATUS_PAID
                    : Billing::STATUS_PARTIALLY_PAID,
                'amount' => max(0, round($payable - $paid, 2)),
            ]);

            return $payment;
        });
    }

    public function void(Billing $billing, ?string $reason = null): void
    {
        $billing->update([
            'status' => Billing::STATUS_VOID,
            'cancelled_reason' => $reason ? \Illuminate\Support\Str::limit($reason, 250, '') : $billing->cancelled_reason,
            'cancelled_by' => $billing->cancelled_by ?? auth()->id(),
        ]);
    }
}
