<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Services\Billing\BillQueryService;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InsuranceBillingController extends Controller
{
    public function __construct(
        private BillQueryService $bills,
        private BillingService $engine,
    ) {
    }

    public function index(Request $request)
    {
        return $this->screen($request, BillQueryService::MODE_INSURANCE, 'insurance.bills');
    }

    public function awaitingReview(Request $request)
    {
        return $this->screen($request, BillQueryService::MODE_REVIEW, 'insurance.reviews');
    }

    public function debtors(Request $request)
    {
        // Match cynox_health's insurance_debtors: only plans still in credit debt.
        $summary = array_values(array_filter(
            $this->bills->planSummary(),
            fn (array $row) => $row['balance'] > 0,
        ));

        $data = $this->pageData($request, BillQueryService::MODE_DEBTORS);
        $data['reviewCount'] = Billing::awaitingReview()->count();

        return view('insurance.debtors', array_merge($data, ['debtorSummary' => $summary]));
    }

    /**
     * Layout-free debtors tab content for the billing screen.
     */
    public function debtorsTab(Request $request)
    {
        $summary = array_values(array_filter(
            $this->bills->planSummary(),
            fn (array $row) => $row['balance'] > 0,
        ));

        $data = $this->pageData($request, BillQueryService::MODE_DEBTORS);


        return view('insurance.partials.debtors-tab', array_merge($data, ['debtorSummary' => $summary]));
    }

    /**
     * Layout-free Insurance Bills tab content for the billing screen.
     */
    public function billsTab(Request $request)
    {
        return view('insurance.partials.bills-tab', $this->pageData($request, BillQueryService::MODE_INSURANCE));
    }

    /**
     * Layout-free Bills Awaiting Review tab content for the billing screen.
     */
    public function reviewTab(Request $request)
    {
        return view('insurance.partials.bills-review-tab', $this->pageData($request, BillQueryService::MODE_REVIEW));
    }

    /**
     * Body used for AJAX filter swaps and as the patient/admission bills fragment.
     */
    public function billsFragment(Request $request)
    {
        $mode = match (true) {
            $request->filled('admission_id') => BillQueryService::MODE_ADMISSION,
            $request->filled('patient_id') => BillQueryService::MODE_PATIENT,
            $request->get('mode') === 'review' => BillQueryService::MODE_REVIEW,
            in_array($request->get('mode'), ['debtors', 'invoiced'], true) => $request->get('mode'),
            default => BillQueryService::MODE_INSURANCE,
        };

        return view('insurance.partials.bills-body', $this->pageData($request, $mode));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:approve,cancel',
            'billing_ids' => 'required|array|min:1',
            'billing_ids.*' => 'exists:billings,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $query = Billing::whereIn('id', $data['billing_ids'])->unsettled();
        $query = $data['action'] === 'approve'
            ? $query->where('is_approved', false)
            : $query;

        $count = 0;

        DB::transaction(function () use ($query, $data, &$count) {
            $query->get()->each(function (Billing $bill) use ($data, &$count) {
                if ($data['action'] === 'approve') {
                    $bill->update(['is_approved' => true]);
                } else {
                    $this->voidBill($bill, $data['reason'] ?? 'Cancelled from insurance bills');
                }
                $count++;
            });
        });

        $verb = $data['action'] === 'approve' ? 'approved' : 'cancelled';

        if ($request->expectsJson()) {
            return response()->json([
                'notify' => [
                    'type' => $count ? 'success' : 'info',
                    'message' => $count . ' bill(s) ' . $verb . '.',
                ],
            ]);
        }

        return redirect()->back()->with('success', $count . ' bill(s) ' . $verb . '.');
    }

    public function authoriseForm(Billing $billing)
    {
        return view('insurance.modals.authorize', [
            'billing' => $billing->load(['patient.user', 'plan']),
            'plans' => $this->bills->plans(),
        ]);
    }

    public function authorise(Request $request, Billing $billing)
    {
        $data = $request->validate([
            'authorization_number' => 'nullable|string|max:120',
            'review' => 'nullable|boolean',
        ]);

        if ($billing->status === Billing::STATUS_VOID) {
            return $this->respond($request, false, 'This bill has been cancelled.');
        }

        $review = (bool) ($data['review'] ?? false);

        $billing->update([
            'auth_code' => $data['authorization_number'] ?? $billing->auth_code,
            'is_approved' => !$review,
        ]);

        return $this->respond(
            $request,
            true,
            $review
                ? 'Saved for later review.'
                : 'Bill authorised to ' . ($billing->plan?->name ?? 'the sponsor') . '.'
        );
    }

    /**
     * Move a bill from the patient onto a sponsor plan. Anything the plan does not
     * cover is written off to the patient (or replaces the patient share when the
     * new plan covers more).
     */
    public function transfer(Request $request, Billing $billing)
    {
        $data = $request->validate([
            'payer_id' => 'required|exists:hmo_plans,id',
            'amount' => 'required|numeric|min:0',
            'authorization_number' => 'nullable|string|max:120',
            'review' => 'nullable|boolean',
        ]);

        if ($billing->status === Billing::STATUS_VOID) {
            return $this->respond($request, false, 'This bill has been cancelled.');
        }

        $newPlan = \App\Models\HmoPlan::findOrFail($data['payer_id']);

        DB::transaction(function () use ($billing, $newPlan, $data) {
            $gross = (float) ($billing->gross_amount ?: $billing->amount);
            $covered = min((float) $data['amount'], $gross);
            $patientShare = max(0, round($gross - $covered, 2));
            $writtenOff = max(0, round((float) $billing->payable_amount - $patientShare, 2));

            $billing->update([
                'plan_id' => $newPlan->id,
                'covered_amount' => round($covered, 2),
                'payable_amount' => $patientShare,
                'amount' => $patientShare,
                'is_insurance_bill' => $covered > 0,
                'is_transferred' => true,
                'transferred_at' => now(),
                'written_off_amount' => round((float) $billing->written_off_amount + $writtenOff, 2),
                'auth_code' => $data['authorization_number'] ?? $billing->auth_code,
                'is_approved' => !(bool) ($data['review'] ?? false),
                'status' => $patientShare <= 0 ? Billing::STATUS_PAID : $billing->status,
            ]);
        });

        return $this->respond($request, true, 'Bill transferred to ' . $newPlan->name . '.');
    }

    public function cancel(Request $request, Billing $billing)
    {
        if ($billing->status === Billing::STATUS_VOID) {
            return $this->respond($request, false, 'This bill is already cancelled.');
        }

        $this->voidBill($billing, $request->input('reason', 'Cancelled from insurance bills'));

        return $this->respond($request, true, 'Bill cancelled.');
    }

    private function voidBill(Billing $billing, string $reason): void
    {
        $billing->update([
            'status' => Billing::STATUS_VOID,
            'cancelled_reason' => $reason,
        ]);
    }

    private function respond(Request $request, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(
                ['notify' => ['type' => $ok ? 'success' : 'error', 'message' => $message]],
                $ok ? 200 : 422
            );
        }

        return redirect()->back()->with($ok ? 'success' : 'error', $message);
    }

    private function screen(Request $request, string $mode, string $view)
    {
        return view($view, $this->pageData($request, $mode));
    }


    private function pageData(Request $request, string $mode): array
    {
        $filters = $request->only(['plan_id', 'type', 'category', 'status', 'search', 'start', 'stop', 'sort', 'patient_id', 'admission_id', 'payer_id']);

        return [
            'mode' => $mode,
            'filters' => $filters,
            'filterAction' => $mode === BillQueryService::MODE_DEBTORS
                ? route('app.insurance.bills.fragment')
                : $request->url(),
            'reviewCount' => Billing::awaitingReview()->count(),
            'filterOptions' => [
                'plans' => $this->bills->plans(),
                'categories' => $this->bills->categories(),
            ],
            'summary' => $this->bills->totals($mode, $filters),
            'billings' => $this->bills->paginate($mode, $filters),
            'isReview' => $mode === BillQueryService::MODE_REVIEW,
        ];
    }


/**
 * Display all services received by patients under insurance.
 */
public function servicesReport(Request $request)
{
    $filters = $request->only([
        'plan_id',
        'patient_id',
        'category',
        'start',
        'stop',
        'approval',
        'status',
        'search',
    ]);

    $report = $this->bills->insuranceServicesReport(
        $filters,
        50
    );

    return view('insurance.services-report', array_merge(
        $report,
        [
            'filters' => $filters,
            'plans' => $this->bills->plans(),
            'categories' => $this->bills->categories(),
        ]
    ));
}

}
