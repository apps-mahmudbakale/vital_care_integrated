<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\Payment;

/**
 * Reverses the billing charges raised for a service request when that
 * request is cancelled or returned. Unpaid/partially-paid charges are
 * voided; amounts already collected are refunded via a negative payment.
 */
class RequestChargeService
{
    public function __construct(private BillingService $billing) {}

    /**
     * Void every billing line for a bill reference (optionally narrowed to a
     * service prefix like 'consumable' or 'pharmacy'). Returns stats.
     */
    public function voidForBillRef(?string $billRef, string|array|null $servicePrefix = null, ?string $reason = null, ?int $serviceId = null): array
    {
        if (! $billRef) {
            return ['voided' => 0, 'refunded' => 0.0, 'billings' => 0];
        }

        $query = Billing::where('bill_ref', $billRef)
            ->where('status', '!=', Billing::STATUS_VOID);

        if ($servicePrefix !== null) {
            $prefixes = array_map(
                fn ($p) => strtolower($p) . ':%',
                (array) $servicePrefix
            );
            $query->where(function ($q) use ($prefixes) {
                foreach ($prefixes as $like) {
                    $q->orWhereRaw('LOWER(service) LIKE ?', [$like]);
                }
            });
        }

        if ($serviceId !== null) {
            $query->where('service_id', $serviceId);
        }

        $stats = ['voided' => 0, 'refunded' => 0.0, 'billings' => 0];

        foreach ($query->get() as $billing) {
            $stats['billings']++;
            $paid = $this->billing->paidTotal($billing);

            if ($paid > 0) {
                $this->refund($billing, $paid, $reason);
                $stats['refunded'] += $paid;
            }

            $this->billing->void($billing, $reason);
            $stats['voided']++;
        }

        return $stats;
    }

    /**
     * Record the refund for the collected amount on a billing as a negative
     * payment, so ledgers and reports net out correctly.
     */
    private function refund(Billing $billing, float $amount, ?string $reason): void
    {
        \App\Models\Payment::create([
            'billing_id'     => $billing->id,
            'bill_ref'       => $billing->bill_ref,
            'paid_by'        => 'patient',
            'payment_method' => 'Refund',
            'paying_amount'  => -1 * $amount,
            'user_id'        => auth()->id(),
            'notes'          => 'Auto-refund — service request cancelled'
                .($reason ? ': '.$reason : ''),
        ]);
    }
}
