<?php

namespace App\Services\Billing;

use App\Models\Billing;
use App\Models\HmoPlan;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\SponsorPayment;
use App\Models\SponsorPaymentAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SponsorSettlementService
{
    /**
     * Unbilled sponsor-covered lines for a plan, optionally limited to a date range.
     */
    public function unbilledLines(HmoPlan $plan, ?string $from = null, ?string $to = null)
    {
        return Billing::query()
            ->insurance()
            ->approved()
            ->where('plan_id', $plan->id)
            ->where('covered_amount', '>', 0)
            ->whereDoesntHave('invoiceLines')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function createInvoice(HmoPlan $plan, ?string $from, ?string $to, ?string $notes = null): Invoice
    {
        $rows = $this->unbilledLines($plan, $from, $to);

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['plan_id' => 'No unbilled sponsor charges for that plan and period.']);
        }

        return DB::transaction(function () use ($rows, $plan, $from, $to, $notes) {
            $invoice = Invoice::create([
                'number' => Invoice::nextNumber(),
                'plan_id' => $plan->id,
                'invoice_date' => now()->toDateString(),
                'period_start' => $from,
                'period_end' => $to,
                'status' => 'draft',
                'notes' => $notes,
                'issued_by' => Auth::id(),
            ]);

            $this->attach($invoice, $rows->pluck('id')->all());

            return $invoice->fresh(['lines']);
        });
    }

    /**
     * Add specific bills to an existing draft invoice.
     */
    public function addBills(Invoice $invoice, array $billingIds): int
    {
        $this->assertDraft($invoice);

        $rows = Billing::query()
            ->insurance()
            ->approved()
            ->where('plan_id', $invoice->plan_id)
            ->where('covered_amount', '>', 0)
            ->whereDoesntHave('invoiceLines')
            ->whereIn('id', $billingIds)
            ->get();

        return DB::transaction(function () use ($invoice, $rows) {
            $this->attach($invoice, $rows->pluck('id')->all());

            return $rows->count();
        });
    }

    public function removeBill(Invoice $invoice, int $billingId): void
    {
        $this->assertDraft($invoice);

        DB::transaction(function () use ($invoice, $billingId) {
            $invoice->lines()->where('billing_id', $billingId)->delete();
            $invoice->recalculate();
        });
    }

    public function issue(Invoice $invoice, ?string $from = null, ?string $to = null): Invoice
    {
        $this->assertDraft($invoice);

        if ($invoice->lines()->count() === 0) {
            throw ValidationException::withMessages(['invoice' => 'An invoice needs at least one bill before it can be issued.']);
        }

        $invoice->update([
            'status' => 'issued',
            'period_start' => $invoice->period_start ?? $from,
            'period_end' => $invoice->period_end ?? $to,
            'issued_by' => Auth::id(),
        ]);

        return $invoice->fresh();
    }

    /**
     * Record money received from a sponsor. Fee-for-service receipts are also matched to
     * specific bills for the receipt detail; capitation receipts are not. Either way the
     * full amount reduces the plan's debtor balance (see BillQueryService::planSummary).
     */
    public function receive(HmoPlan $plan, array $data): SponsorPayment
    {
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
        }

        $capitation = (bool) ($data['is_capitation'] ?? false);
        $invoice = !empty($data['invoice_id']) ? Invoice::find($data['invoice_id']) : null;

        return DB::transaction(function () use ($plan, $data, $amount, $capitation, $invoice) {
            $payment = SponsorPayment::create([
                'plan_id' => $plan->id,
                'invoice_id' => $invoice?->id,
                'received_at' => $data['received_at'] ?? now()->toDateString(),
                'amount' => $amount,
                'is_capitation' => $capitation,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'cashpoint_id' => $data['cashpoint_id'] ?? null,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => Auth::id(),
            ]);

            if ($capitation) {
                // Capitation is a fixed per-member payment; it reconciles the sponsor balance
                // but is not tied to individual bills.
                $payment->update(['allocated_amount' => $amount]);

                return $payment->fresh();
            }

            $remaining = $amount;

            $candidates = Billing::query()
                ->insurance()
                ->approved()
                ->where('plan_id', $plan->id)
                ->when($invoice, fn ($q) => $q->whereHas('invoiceLines', fn ($l) => $l->where('invoice_id', $invoice->id)))
                ->where('covered_amount', '>', 0)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            $allocated = 0;

            foreach ($candidates as $bill) {
                if ($remaining <= 0.001) {
                    break;
                }

                $owe = $this->sponsorOwes($bill);

                if ($owe <= 0.001) {
                    continue;
                }

                $slice = min($owe, $remaining);

                SponsorPaymentAllocation::create([
                    'sponsor_payment_id' => $payment->id,
                    'billing_id' => $bill->id,
                    'amount' => round($slice, 2),
                ]);

                if ($this->sponsorOwes($bill) <= 0.001) {
                    $this->markSettledBySponsor($bill);
                }

                $allocated += $slice;
                $remaining -= $slice;
            }

            $payment->update(['allocated_amount' => round($allocated, 2)]);

            return $payment->fresh(['allocations']);
        });
    }

    public function sponsorOwes(Billing $bill): float
    {
        $paid = (float) SponsorPaymentAllocation::where('billing_id', $bill->id)->sum('amount');

        return max(0, round((float) $bill->covered_amount - $paid, 2));
    }

    private function markSettledBySponsor(Billing $bill): void
    {
        if ($bill->status === Billing::STATUS_VOID) {
            return;
        }

        $bill->update([
            'status' => $bill->outstanding() <= 0.001 ? Billing::STATUS_PAID : Billing::STATUS_PARTIALLY_PAID,
        ]);
    }

    private function attach(Invoice $invoice, array $billingIds): void
    {
        if (empty($billingIds)) {
            return;
        }

        $bills = Billing::whereIn('id', $billingIds)->get()->keyBy('id');

        foreach ($billingIds as $id) {
            InvoiceLine::create([
                'invoice_id' => $invoice->id,
                'billing_id' => $id,
                'amount' => $bills[$id]->covered_amount,
            ]);
        }

        $invoice->recalculate();
    }

    private function assertDraft(Invoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            throw ValidationException::withMessages(['invoice' => 'Issued invoices can no longer be edited.']);
        }
    }
}
