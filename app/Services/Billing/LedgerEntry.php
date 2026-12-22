<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\Payment;
use Carbon\Carbon;

/**
 * One row of the patient/admission ledger: either a charge (billing) or a
 * payment/refund (payment), normalized so the Bills tab can render and filter
 * both kinds with the cynox_health transaction-type taxonomy.
 */
class LedgerEntry
{
    public const KIND_CHARGE = 'charge';
    public const KIND_PAYMENT = 'payment';

    public string $kind;
    public string $txnType;
    public ?Billing $billing = null;
    public ?Payment $payment = null;
    public Carbon $date;
    public string $description = '';
    public ?float $quantity = null;
    public float $amount = 0.0;
    public ?string $planName = null;
    public bool $isInsurance = false;
    public bool $hasDiscount = false;
    public string $statusKey = '';
    public string $statusLabel = '';
    public string $statusColor = 'secondary';
    public ?string $billRef = null;
    public ?int $billingId = null;
    public ?int $paymentId = null;
    public float $outstanding = 0.0;
    public bool $settled = false;
    public ?string $paymentMethod = null;
    public ?string $paymentNotes = null;

    public static function fromBilling(Billing $billing): self
    {
        $entry = new self();
        $entry->kind = self::KIND_CHARGE;
        $entry->billing = $billing;
        $entry->date = $billing->created_at;
        $entry->txnType = $billing->status === Billing::STATUS_VOID
            ? 'reversal'
            : ($billing->is_insurance_bill ? 'insurance-credit' : 'credit');
        $entry->hasDiscount = (float) ($billing->written_off_amount ?? 0) > 0
            && $billing->status !== Billing::STATUS_VOID;
        $entry->isInsurance = (bool) $billing->is_insurance_bill;
        $entry->planName = $billing->plan?->name;
        $entry->description = (string) $billing->service;
        $entry->quantity = $billing->quantity !== null ? (float) $billing->quantity : null;
        $entry->amount = (float) $billing->amount;
        $entry->outstanding = $billing->outstanding();
        $entry->settled = in_array($billing->status, [Billing::STATUS_PAID, Billing::STATUS_VOID], true)
            || $billing->isSettled();
        $entry->billRef = $billing->bill_ref;
        $entry->billingId = $billing->id;

        [$entry->statusKey, $entry->statusLabel, $entry->statusColor] = match ($billing->status) {
            Billing::STATUS_PAID => ['paid', 'Paid', 'success'],
            Billing::STATUS_PARTIALLY_PAID => ['partially_paid', 'Part Paid', 'info'],
            Billing::STATUS_VOID => ['void', 'Cancelled', 'secondary'],
            default => ['unpaid', 'Unpaid', 'warning'],
        };

        return $entry;
    }

    /**
     * @param array<int, string> $methodNames payment_methods id => name lookup
     */
    public static function fromPayment(Payment $payment, array $methodNames = []): self
    {
        $isRefund = (float) $payment->paying_amount < 0
            || strtolower((string) $payment->payment_method) === 'refund';

        $entry = new self();
        $entry->kind = self::KIND_PAYMENT;
        $entry->payment = $payment;
        $entry->date = $payment->created_at;
        $entry->txnType = $isRefund
            ? 'refund'
            : ($payment->plan?->is_insurance ? 'insurance-debit' : 'debit');
        $entry->isInsurance = (bool) ($payment->plan?->is_insurance);
        $entry->planName = $payment->plan?->name ?? $payment->billing?->plan?->name;
        $entry->description = (string) ($payment->billing?->service ?: 'Payment');
        $entry->amount = (float) $payment->paying_amount;
        $entry->outstanding = 0.0;
        $entry->settled = true;
        $entry->statusKey = 'paid';
        $entry->statusLabel = $isRefund ? 'Refunded' : 'Completed';
        $entry->statusColor = $isRefund ? 'info' : 'success';
        $entry->billRef = $payment->bill_ref ?: $payment->billing?->bill_ref;
        $entry->billingId = $payment->billing_id;
        $entry->paymentId = $payment->id;
        $entry->paymentMethod = is_numeric($payment->payment_method)
            ? ($methodNames[(int) $payment->payment_method] ?? (string) $payment->payment_method)
            : $payment->payment_method;
        $entry->paymentNotes = $payment->notes;

        return $entry;
    }
}
