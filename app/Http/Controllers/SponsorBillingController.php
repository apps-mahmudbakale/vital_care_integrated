<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\CashPoint;
use App\Models\HmoPlan;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\SponsorPayment;
use App\Services\Billing\BillQueryService;
use App\Services\Billing\SponsorSettlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SponsorBillingController extends Controller
{
    public function __construct(
        private SponsorSettlementService $settlement,
        private BillQueryService $bills,
    ) {
    }

    public function index(Request $request)
    {
        $this->authorizeBilling();

        $plans = HmoPlan::insurance()
            ->orderBy('name')
            ->get()
            ->map(function (HmoPlan $plan) {
                $plan->covered_total = (float) $plan->billings()->insurance()->sum('covered_amount');
                $plan->open_lines = $this->settlement->unbilledLines($plan)->count();
                $plan->invoices_count = Invoice::where('plan_id', $plan->id)->count();
                $plan->paid_total = (float) SponsorPayment::where('plan_id', $plan->id)->sum('amount');

                return $plan;
            });

        $recent = Billing::insurance()
            ->with(['patient.user', 'plan'])
            ->latest()
            ->limit(50)
            ->get();

        $summary = $this->bills->planSummary();

        return view('billing.sponsors', compact('plans', 'recent', 'summary'));
    }

    public function invoice(Request $request)
    {
        $validated = $request->validate([
            'plan_id' => 'required|exists:hmo_plans,id',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
        ]);

        $plan = HmoPlan::findOrFail($validated['plan_id']);

        $invoice = $this->settlement->createInvoice(
            $plan,
            $validated['period_start'] ?? null,
            $validated['period_end'] ?? null
        );

        return redirect()
            ->route('app.billing.sponsor-invoice', $invoice->id)
            ->with('success', 'Invoice ' . $invoice->number . ' drafted with ' . $invoice->lines()->count() . ' bill(s).');
    }

    public function invoices(Request $request, HmoPlan $plan)
    {
        $invoices = Invoice::where('plan_id', $plan->id)
            ->withCount('lines')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        $unbilled = $this->settlement->unbilledLines($plan);

        return view('billing.sponsors.partials.plan-invoices', [
            'plan' => $plan,
            'invoices' => $invoices,
            'unbilled' => $unbilled,
            'draft' => $invoices->firstWhere('status', 'draft'),
            'selectedInvoiceId' => (int) $request->get('invoice_id', $invoices->firstWhere('status', 'draft')?->id),
        ]);
    }

    public function storeInvoice(Request $request, HmoPlan $plan)
    {
        $validated = $request->validate([
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'notes' => 'nullable|string|max:500',
        ]);

        $invoice = $this->settlement->createInvoice(
            $plan,
            $validated['period_start'] ?? null,
            $validated['period_end'] ?? null,
            $validated['notes'] ?? null
        );

        return $this->respond($request, 'Draft invoice ' . $invoice->number . ' created.', [
            'redirect' => route('app.billing.sponsors.invoices', ['plan' => $plan->id, 'invoice_id' => $invoice->id]),
        ]);
    }

    public function addBills(Request $request, HmoPlan $plan, Invoice $invoice)
    {
        abort_unless($invoice->plan_id === $plan->id, 404);

        $validated = $request->validate([
            'billing_ids' => 'required|array|min:1',
            'billing_ids.*' => 'exists:billings,id',
        ]);

        $added = $this->settlement->addBills($invoice, $validated['billing_ids']);

        return $this->respond($request, $added . ' bill(s) added to ' . $invoice->number . '.', [
            'redirect' => route('app.billing.sponsors.invoices', ['plan' => $plan->id, 'invoice_id' => $invoice->id]),
        ]);
    }

    public function removeBill(Request $request, HmoPlan $plan, Invoice $invoice, int $billingId)
    {
        abort_unless($invoice->plan_id === $plan->id, 404);

        $this->settlement->removeBill($invoice, $billingId);

        return $this->respond($request, 'Bill removed from ' . $invoice->number . '.', [
            'redirect' => route('app.billing.sponsors.invoices', ['plan' => $plan->id, 'invoice_id' => $invoice->id]),
        ]);
    }

    public function issue(Request $request, Invoice $invoice)
    {
        $invoice = $this->settlement->issue($invoice);

        return $this->respond($request, 'Invoice ' . $invoice->number . ' issued.', [
            'redirect' => route('app.billing.sponsor-invoice', $invoice->id),
        ]);
    }

    public function paymentForm(HmoPlan $plan)
    {
        $summary = collect($this->bills->planSummary($plan->id))->first();

        return view('billing.sponsors.partials.fee-for-service-payment', [
            'plan' => $plan,
            'balance' => max(0, (float) ($summary['balance'] ?? 0)),
            'cashpoints' => CashPoint::orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::orderBy('name')->get(),
            'invoices' => Invoice::where('plan_id', $plan->id)->orderByDesc('id')->get(),
        ]);
    }

    public function receivePayment(Request $request, HmoPlan $plan)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'received_at' => 'nullable|date',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'cashpoint_id' => 'nullable|exists:cash_points,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
            'is_capitation' => 'nullable|boolean',
        ]);

        $payment = $this->settlement->receive($plan, $validated);

        return $this->respond(
            $request,
            '₦' . number_format((float) $payment->amount, 2) . ' received from ' . $plan->name . '.',
            ['redirect' => route('app.billing.sponsors.payment.receipt', [$plan->id, $payment->id])]
        );
    }

    public function paymentReceipt(HmoPlan $plan, SponsorPayment $payment)
    {
        $this->authorizeBilling();

        abort_unless($payment->plan_id === $plan->id, 404);

        $payment->load(['plan', 'allocations.billing.patient.user', 'paymentMethod', 'receiver']);

        return view('billing.sponsors.payment-receipt', compact('plan', 'payment'));
    }

    public function showInvoice(Invoice $invoice)
    {
        $this->authorizeBilling();

        $invoice->load(['plan', 'lines.billing.patient.user', 'issuer']);

        return view('billing.sponsor-invoice', compact('invoice'));
    }

    private function authorizeBilling(): void
    {
        abort_unless(auth()->user()?->can('read-billing'), 403);
    }

    private function respond(Request $request, string $message, array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'notify' => ['type' => 'success', 'message' => $message],
            ], $extra));
        }

        return redirect($extra['redirect'] ?? back()->getTargetUrl())->with('success', $message);
    }
}
