<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Drug;
use App\Models\HmoPlan;
use App\Models\OphthalmologyProcedure;
use App\Models\Billing;
use App\Models\Laboratory;
use App\Models\Radiology;
use App\Models\Speciality;
use App\Models\DrugRequest;
use App\Models\Payment;
use App\Models\CashPoint;
use App\Models\Patient;
use App\Models\PaymentMethod;
use App\Models\RefundRequest;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use App\Services\Billing\BillQueryService;
use App\Services\Billing\BillingService;
use App\Services\Billing\PriceBreakdown;
use App\Services\Billing\SponsorSettlementService;
use App\Services\ServiceRequestHandler;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
  public function __construct(private BillQueryService $bills)
  {
  }

  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $debtorPatients = null;
    $debtors = $this->bills->privateDebtors(
        $request->only(['branch_id', 'patient_id', 'plan_id']),
        20,
        $debtorPatients,
    );

            // AJAX refresh returns only the table partial
            if ($request->ajax()) {
                return view('billing.partials.debtor-table', compact('debtors'));
            }

    $billings = Billing::with(['patient.user', 'user'])->latest()->paginate(20);

    $filters = $request->only(['branch_id', 'patient_id', 'plan_id', 'page']);

    $creditorFilters = [
      'branch_id' => $request->input('creditor_branch_id'),
      'patient_id' => $request->input('creditor_patient_id'),
      'plan_id' => $request->input('creditor_plan_id'),
      'page' => $request->input('creditor_page'),
    ];

    // Outstanding insurance sponsor balances for the Insurance Debtors tab.
    $debtorSummary = array_values(array_filter(
      $this->bills->planSummary(),
      fn (array $row) => ($row['balance'] ?? 0) > 0,
    ));

    $selectedPlan = $request->filled('plan_id') ? HmoPlan::find((int) $request->input('plan_id')) : null;

    // Proforma (quotation) invoices for sponsors with outstanding balances.
    $proformas = collect($this->buildProformas());

    // Refunds awaiting approval.
    $refunds = RefundRequest::with(['patient.user', 'requester'])
      ->where('status', RefundRequest::STATUS_PENDING)
      ->latest()
      ->paginate(20);

    // Bills awaiting review tab data.
    $reviewFilters = [];
    $reviewSummary = $this->bills->totals(BillQueryService::MODE_REVIEW, $reviewFilters);
    $reviewBillings = $this->bills->paginate(BillQueryService::MODE_REVIEW, $reviewFilters);
    $reviewFilterOptions = ['plans' => $this->bills->plans(), 'categories' => $this->bills->categories()];
    $reviewFilterAction = $request->url();

    // Insurance bills tab data.
    $insuranceBillsFilters = [];
    $insuranceBillsSummary = $this->bills->totals(BillQueryService::MODE_INSURANCE, $insuranceBillsFilters);
    $insuranceBills = $this->bills->paginate(BillQueryService::MODE_INSURANCE, $insuranceBillsFilters);
    $insuranceBillsFilterOptions = ['plans' => $this->bills->plans(), 'categories' => $this->bills->categories()];
    $insuranceBillsFilterAction = $request->url();

    return view('billing.index', [
    'debtors'  => $debtors,
    'debtorPatients' => $debtorPatients ?? collect(),
                'branches' => Branch::orderBy('name')->get(['id', 'name']),
                'plans'    => HmoPlan::orderBy('name')->get(['id', 'name']),
                'patients' => Patient::with('user:id,firstname,lastname')->get(['id', 'user_id', 'hospital_no']),
      'billings' => $billings,
      // Patient wallet credits plus sponsor plans in credit.
      'creditors' => $this->bills->creditors($creditorFilters),
      'newPaymentUrl' => route('app.billing.new-payment'),
      // Insurance Debtors tab (Cynox-style outstanding sponsor balances).
      'debtorSummary' => $debtorSummary,
      'selectedPlan' => $selectedPlan,
      // Bills awaiting review tab data.
      'reviewSummary' => $reviewSummary,
      'reviewFilterAction' => $reviewFilterAction,
      'reviewFilterOptions' => $reviewFilterOptions,
      'reviewFilters' => $reviewFilters,
      'reviewBillings' => $reviewBillings,
      // Insurance bills tab data.
      'insuranceBillsSummary' => $insuranceBillsSummary,
      'insuranceBillsFilterAction' => $insuranceBillsFilterAction,
      'insuranceBillsFilterOptions' => $insuranceBillsFilterOptions,
      'insuranceBillsFilters' => $insuranceBillsFilters,
      'insuranceBills' => $insuranceBills,
      // Proforma invoices for sponsors with outstanding balances.
      'proformas' => $proformas,
      // Refunds awaiting approval.
      'refunds' => $refunds,
    ]);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    //
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
//    dd($request->all());
    $request_ref = str()->random(6);
    if ($request->service_category == 'consultations') {
      $consult = Speciality::find($request->service_id);

      $serviceHandler = new ServiceRequestHandler();
      $billingRecord = $serviceHandler->handleServiceRequest($consult->name, $request->patient_id, 'consultations', $request->service_type, $request_ref, 1);
      // Generate unique access code
//      $accessCode = 'FU-' . strtoupper(Str::random(6));

    } elseif ($request->service_category == 'laboratory') {
      $lab = Laboratory::find($request->service_id);
      $serviceHandler = new ServiceRequestHandler();
      $billingRecord = $serviceHandler->handleServiceRequest($lab->name, $request->patient_id, 'laboratory', $request_ref, 1);
    } elseif ($request->service_category == 'pharmacy') {
      $drug = Drug::find($request->service_id);
      $serviceHandler = new ServiceRequestHandler();
      $billingRecord = $serviceHandler->handleServiceRequest($drug->name, $request->patient_id, 'pharmacy', $request_ref, 1);
    }elseif ($request->service_category == 'ophthicals') {
      //  dd($request->all());
      $optic = OphthalmologyProcedure::find($request->service_id);
      $serviceHandler = new ServiceRequestHandler();
      $billingRecord = $serviceHandler->handleServiceRequest($optic->name, $request->patient_id, 'ophthicals', $request_ref, 1);
    }elseif ($request->service_category == 'radiology'){
      $imaging = Radiology::find($request->service_id);
      $serviceHandler = new ServiceRequestHandler();
      $billingRecord = $serviceHandler->handleServiceRequest($imaging->name, $request->patient_id, 'radiology', $request_ref, 1);
    }
    return redirect()->back()->with('success', 'Bill Added Successfully!');

  }

  /**
   * Display the specified resource.
   */
  public function show($ref)
  {
    $amount = Billing::where('bill_ref', $ref)
      ->get()
      ->sum(fn (Billing $b) => (float) ($b->payable_amount ?? $b->amount));
    $billing = Billing::with('patient')->where('bill_ref', $ref)->first();

    return view('billing.show', compact('amount', 'ref', 'billing'));
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Billing $billing)
  {
    //
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Billing $billing)
  {
    //
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Billing $billing)
  {
    //
  }
  public function paymentForm($ref)
  {
      $itemIds = request('items') ? explode(',', request('items')) : [];

      $query = Billing::query()->unsettled();

      if (!empty($itemIds)) {
          $query->whereIn('id', $itemIds);
      } elseif ($ref !== 'bulk') {
          $query->where('bill_ref', $ref);
      } else {
          return redirect()->back()->with('error', 'No items selected for payment.');
      }

      $items = $query->get();

      if ($items->isEmpty()) {
          return redirect()->back()->with('error', 'Selected items are already paid or invalid.');
      }

      $amount = $items->sum(fn (Billing $item) => $item->outstanding());
      $billing = $items->first(); // For patient info
      $cashpoints = CashPoint::all();
      $patient = $billing->chargePatient();
      $walletBalance = $patient?->wallet?->balance ?? 0;
      $creditAvailable = $patient?->wallet?->available_credit ?? 0;
      $creditExpiry = $patient?->wallet?->credit_expires_at;

      return view('billing.payment', compact('amount', 'items', 'billing', 'ref', 'cashpoints', 'walletBalance', 'creditAvailable', 'creditExpiry'));
  }

  public function processPayment(Request $request)
  {
      $request->validate([
          'bill_ref'      => 'required',
          'billing_ids'   => 'required|array',
          'billing_ids.*' => 'exists:billings,id',
          'amount_paid'   => 'required|numeric',
          'payment_method'=> 'required',
          'cashpoint_id'  => 'nullable|exists:cash_points,id',
      ]);

      $isWallet = $request->payment_method === 'wallet';
      $isCredit = $request->payment_method === 'credit';

      try {
          \DB::transaction(function() use ($request, $isWallet, $isCredit) {
              $billings = Billing::whereIn('id', $request->billing_ids)->get();
              $totalAmount = $billings->sum(fn (Billing $b) => $b->outstanding());

              if ($isWallet) {
                  $patient = $billings->first()?->chargePatient();
                  if (!$patient) throw new \Exception('Patient not found for wallet payment.');
                  $wallet = Wallet::firstOrCreate(['patient_id' => $patient->id], ['balance' => 0]);
                  if ($wallet->balance < $totalAmount) throw new \Exception('Insufficient wallet balance.');
                  $wallet->decrement('balance', $totalAmount);
                  WalletTransaction::create([
                      'wallet_id'          => $wallet->id,
                      'transaction_type'   => 'debit',
                      'transaction_amount' => $totalAmount,
                      'transaction_id'     => 'WP-' . strtoupper(Str::random(10)),
                      'payment_method'     => 'Wallet',
                      'notes'              => 'Bill payment — ref: ' . $request->bill_ref,
                      'recorded_by'        => auth()->id(),
                  ]);
              }

              if ($isCredit) {
                  $patient = $billings->first()?->chargePatient();
                  if (!$patient) throw new \Exception('Patient not found for credit payment.');
                  $wallet = Wallet::firstOrCreate(['patient_id' => $patient->id], ['balance' => 0, 'credit_limit' => 0, 'credit_used' => 0]);
                  if (!$wallet->hasCreditActive()) throw new \Exception('Patient does not have an active credit limit.');
                  if ($wallet->available_credit < $totalAmount) throw new \Exception('Insufficient credit. Available: ₦' . number_format($wallet->available_credit, 2));
                  $wallet->increment('credit_used', $totalAmount);
                  WalletTransaction::create([
                      'wallet_id'          => $wallet->id,
                      'transaction_type'   => 'credit_used',
                      'transaction_amount' => $totalAmount,
                      'transaction_id'     => 'CR-' . strtoupper(Str::random(10)),
                      'payment_method'     => 'Credit',
                      'notes'              => 'Billed on credit — ref: ' . $request->bill_ref,
                      'recorded_by'        => auth()->id(),
                  ]);
              }

              $billingService = app(\App\Services\Billing\BillingService::class);
              $methodLabel = $isWallet ? 'Wallet' : ($isCredit ? 'Credit' : $request->payment_method);

              foreach ($billings as $billing) {
                  $billingService->settle($billing, $billing->outstanding(), $methodLabel, [
                      'cashpoint_id' => ($isWallet || $isCredit) ? null : $request->cashpoint_id,
                      'user_id'      => auth()->id(),
                      'notes'        => $request->notes,
                  ]);
              }
          });
      } catch (\Exception $e) {
          return redirect()->back()->with('error', $e->getMessage());
      }

      // Always land on the receipt, which auto-triggers the print dialog.
      $receiptUrl = route('app.billing.receipt', $request->bill_ref)
          . '?items=' . implode(',', $request->billing_ids);

      if ($request->expectsJson()) {
          return response()->json([
              'receipt_url' => $receiptUrl,
              'notify' => ['type' => 'success', 'message' => 'Payment processed successfully.'],
          ]);
      }

      return redirect()->to($receiptUrl);
  }

  public function receipt($ref)
  {
      $itemIds = request('items') ? explode(',', request('items')) : [];

      $query = Billing::query();

      if (!empty($itemIds)) {
          $query->whereIn('id', $itemIds);
      } elseif ($ref !== 'bulk') {
          $query->where('bill_ref', $ref);
      } else {
           return redirect()->back()->with('error', 'No items selected for receipt.');
      }

      $items = $query->get();

      if ($items->isEmpty()) {
          return redirect()->back()->with('error', 'No items found for receipt.');
      }

      $billing = $items->first();
      $amount = $items->sum(fn (Billing $b) => (float) ($b->payable_amount ?? $b->amount));
      $payment = Payment::with(['paymentMethod', 'user', 'cashPoint'])->where('bill_ref', $ref)->latest()->first();

      // If payment not found by ref (e.g. bulk), assume full amount paid or try to find by item's ref
      if (!$payment && $billing->bill_ref) {
           $payment = Payment::with(['paymentMethod', 'user', 'cashPoint'])->where('bill_ref', $billing->bill_ref)->latest()->first();
      }

      $settings = app(\App\Settings\SystemSettings::class);

      return view('billing.receipt', compact('items', 'billing', 'amount', 'payment', 'ref', 'settings'));
  }

  public function invoice($ref)
  {
      $itemIds = request('items') ? explode(',', request('items')) : [];

      // For invoice, we might want to allow passing specific IDs from different refs if needed,
      // but usually invoices are per ref. However, based on the request, we can select items.
      // If we are coming from patient profile with "bulk" selection, $ref might be 'bulk' or a specific one.
      // If 'bulk', we rely solely on itemIds.

      $query = Billing::query();

      if (!empty($itemIds)) {
          $query->whereIn('id', $itemIds);
      } elseif ($ref !== 'bulk') {
          $query->where('bill_ref', $ref);
      } else {
           return redirect()->back()->with('error', 'No items selected for invoice.');
      }

      $items = $query->get();

      if ($items->isEmpty()) {
          return redirect()->back()->with('error', 'No items found.');
      }

      $billing = $items->first();
      $amount = $items->sum(fn (Billing $b) => (float) ($b->payable_amount ?? $b->amount));

      return view('billing.invoice', compact('items', 'billing', 'amount', 'ref'));
  }

  /**
   * Cynox-style New Payment modal: patient deposits and sponsor fee-for-service receipts.
   */
  public function newPaymentForm(Request $request)
  {
    $patients = Patient::with('user')->get()->sortBy(
      fn (Patient $patient) => strtolower(trim(($patient->user->firstname ?? '') . ' ' . ($patient->user->lastname ?? '')))
    )->values();

    $plans = HmoPlan::insurance()->orderBy('name')->get();

    $patientBalances = $this->patientOutstandingBalances($patients);

    $walletBalances = Wallet::whereIn('patient_id', $patients->pluck('id'))
      ->pluck('balance', 'patient_id');

    $planBalances = collect($this->bills->planSummary())
      ->pluck('balance', 'plan_id')
      ->map(fn ($balance) => round((float) $balance, 2))
      ->all();

    $selectedPatientId = (int) $request->input('patient_id') ?: null;
    $selectedPlanId = (int) $request->input('plan_id') ?: null;

    return view('billing.partials.new-payment', [
      'patients' => $patients,
      'plans' => $plans,
      'cashpoints' => CashPoint::orderBy('name')->get(),
      'paymentMethods' => PaymentMethod::orderBy('name')->get(),
      'patientBalances' => $patientBalances,
      'walletBalances' => $walletBalances,
      'planBalances' => $planBalances,
      'selectedPatientId' => $selectedPatientId,
      'selectedPlanId' => $selectedPlanId,
      'activeTab' => $selectedPlanId ? 'plan' : 'patient',
    ]);
  }

  /**
   * Outstanding balance per patient for the New Payment modal.
   *
   * billings.user_id holds either patients.id (new rows) or patients.user_id
   * (legacy rows), so both keys are indexed per patient. Computed with two
   * aggregate queries instead of a per-patient/per-bill loop, which timed out
   * on large datasets.
   */
  private function patientOutstandingBalances($patients): array
  {
    $keyToPatientIds = [];
    foreach ($patients as $patient) {
      foreach (array_unique(array_filter([$patient->id, $patient->user_id])) as $key) {
        $keyToPatientIds[$key][] = $patient->id;
      }
    }

    $balances = [];

    $bills = Billing::query()
      ->unsettled()
      ->get(['id', 'user_id', 'amount', 'payable_amount']);

    if ($bills->isNotEmpty()) {
      $paid = DB::table('payments')
        ->join('billings', 'payments.billing_id', '=', 'billings.id')
        ->whereNotIn('billings.status', [Billing::STATUS_PAID, Billing::STATUS_VOID])
        ->groupBy('payments.billing_id')
        ->selectRaw('payments.billing_id as billing_id, SUM(payments.paying_amount) as total')
        ->pluck('total', 'billing_id');

      foreach ($bills as $bill) {
        $payable = $bill->payable_amount !== null ? (float) $bill->payable_amount : (float) $bill->amount;
        $outstanding = max(0, round($payable - (float) ($paid[$bill->id] ?? 0), 2));

        foreach ($keyToPatientIds[$bill->user_id] ?? [] as $patientId) {
          $balances[$patientId] = ($balances[$patientId] ?? 0) + $outstanding;
        }
      }
    }

    return array_map(fn ($balance) => round($balance, 2), $balances);
  }

  public function storeNewPayment(Request $request)
  {
    $validated = $request->validate([
      'patient_id' => 'required_without:plan_id|nullable|exists:patients,id',
      'plan_id' => 'required_without:patient_id|nullable|exists:hmo_plans,id',
      'amount' => 'required|numeric|min:0.01',
      'cashpoint_id' => 'nullable|exists:cash_points,id',
      'payment_method_id' => 'nullable|exists:payment_methods,id',
      'payment_method' => 'nullable|string|max:120',
      'reference' => 'nullable|string|max:120',
      'notes' => 'nullable|string|max:500',
      'is_capitation' => 'nullable|boolean',
    ]);

    $amount = round((float) $validated['amount'], 2);
    $method = PaymentMethod::find($validated['payment_method_id'] ?? null)?->name
      ?? ($validated['payment_method'] ?? 'Cash');
    $notes = $validated['notes'] ?? null;
    $reference = $validated['reference'] ?? null;

    if (!empty($validated['plan_id'])) {
      $plan = HmoPlan::findOrFail($validated['plan_id']);

      $payment = app(SponsorSettlementService::class)->receive($plan, [
        'amount' => $amount,
        'received_at' => now()->toDateString(),
        'payment_method_id' => $validated['payment_method_id'] ?? null,
        'cashpoint_id' => $validated['cashpoint_id'] ?? null,
        'reference' => $reference,
        'notes' => $notes,
        'is_capitation' => $validated['is_capitation'] ?? false,
      ]);

      return response()->json([
        'notify' => [
          'type' => 'success',
          'message' => '₦' . number_format($amount, 2) . ' received from ' . $plan->name . '.',
        ],
        'redirect' => route('app.billing.sponsors.payment.receipt', [$plan->id, $payment->id]),
      ]);
    }

    $patient = Patient::findOrFail($validated['patient_id']);
    $keys = array_values(array_unique([$patient->id, $patient->user_id]));
    $remaining = $amount;
    $paidBillIds = [];

    \DB::transaction(function () use ($patient, $keys, $method, $reference, $notes, $validated, &$remaining, &$paidBillIds) {
      $bills = Billing::query()
        ->unsettled()
        ->whereIn('user_id', $keys)
        ->orderBy('created_at')
        ->orderBy('id')
        ->get();

      $billingService = app(\App\Services\Billing\BillingService::class);
      $paymentNotes = trim('New payment' . ($reference ? ' — ref: ' . $reference : '') . ($notes ? ' — ' . $notes : ''));

      foreach ($bills as $bill) {
        if ($remaining <= 0.001) {
          break;
        }

        $slice = min($bill->outstanding(), $remaining);

        if ($slice <= 0.001) {
          continue;
        }

        $billingService->settle($bill, $slice, $method, [
          'cashpoint_id' => $validated['cashpoint_id'] ?? null,
          'user_id' => auth()->id(),
          'notes' => $paymentNotes,
        ]);

        $paidBillIds[] = $bill->id;
        $remaining = round($remaining - $slice, 2);
      }

      if ($remaining > 0.001) {
        $wallet = Wallet::firstOrCreate(['patient_id' => $patient->id], ['balance' => 0]);
        $wallet->increment('balance', $remaining);

        WalletTransaction::create([
          'wallet_id' => $wallet->id,
          'transaction_type' => 'credit',
          'transaction_amount' => $remaining,
          'transaction_id' => 'PAY-' . strtoupper(Str::random(10)),
          'cashpoint_id' => $validated['cashpoint_id'] ?? null,
          'payment_method' => $method,
          'notes' => $paymentNotes . ' (credit balance)',
          'recorded_by' => auth()->id(),
        ]);
      }
    });

    $applied = round($amount - $remaining, 2);
    $walletCredit = round($remaining, 2);

    $message = '₦' . number_format($amount, 2) . ' received. ₦' . number_format($applied, 2) . ' applied to outstanding bills.';
    if ($walletCredit > 0) {
      $message .= ' ₦' . number_format($walletCredit, 2) . ' credited to the patient\'s wallet.';
    }

    $response = [
      'notify' => [
        'type' => 'success',
        'message' => $message,
      ],
    ];

    // Bills were settled — open the receipt in a new tab, which auto-prints.
    if ($paidBillIds) {
      $response['receipt_url'] = route('app.billing.receipt', 'bulk')
        . '?items=' . implode(',', array_unique($paidBillIds));
    }

    return response()->json($response);
  }

  /**
   * Proforma (quotation) invoices for sponsors with outstanding balances.
   *
   * Layout-free content for the billing screen's "Pro Forma Invoices" tab. A
   * proforma is raised whenever a sponsor plan still owes money (Plan.balance >
   * 0); the outstanding covered share becomes the quotation amount.
   */
  public function proformas(Request $request)
  {
      return view('billing.partials.proforma-list', [
          'proformas' => collect($this->buildProformas()),
          'plans' => $this->bills->plans(),
      ]);
  }

  public function refunds(Request $request)
  {
      $refunds = RefundRequest::with(['patient.user', 'requester'])
          ->where('status', RefundRequest::STATUS_PENDING)
          ->latest()
          ->paginate(20);

      return view('billing.partials.refunds-list', compact('refunds'));
  }

  public function resolveRefund(Request $request, RefundRequest $refundRequest)
  {
      if ($refundRequest->status !== RefundRequest::STATUS_PENDING) {
          return response()->json([
              'notify' => ['type' => 'error', 'message' => 'This refund request has already been processed.'],
          ], 422);
      }

      try {
          \DB::transaction(function () use ($refundRequest) {
              $locked = RefundRequest::whereKey($refundRequest->id)->lockForUpdate()->firstOrFail();

              if ($locked->status !== RefundRequest::STATUS_PENDING) {
                  throw new \RuntimeException('This refund request has already been processed.');
              }

              $wallet = Wallet::whereKey($locked->wallet_id)->lockForUpdate()->firstOrFail();
              $amount = (float) $locked->amount;

              if ((float) $wallet->balance < $amount) {
                  throw new \RuntimeException('Insufficient wallet balance to approve this refund.');
              }

              $wallet->decrement('balance', $amount);

              WalletTransaction::create([
                  'wallet_id'          => $wallet->id,
                  'transaction_type'   => 'refund',
                  'transaction_amount' => $amount,
                  'transaction_id'     => 'RF-' . strtoupper(Str::random(10)),
                  'payment_method'     => 'Refund',
                  'notes'              => $locked->notes ?: 'Approved refund request #' . $locked->id,
                  'recorded_by'        => auth()->id(),
              ]);

              $locked->update([
                  'status'      => RefundRequest::STATUS_APPROVED,
                  'approved_by' => auth()->id(),
                  'resolved_at' => now(),
              ]);
          });
      } catch (\RuntimeException $e) {
          return response()->json([
              'notify' => ['type' => 'error', 'message' => $e->getMessage()],
          ], 422);
      }

      return response()->json([
          'notify' => ['type' => 'success', 'message' => 'Refund resolved successfully.'],
      ]);
  }

  public function declineRefund(Request $request, RefundRequest $refundRequest)
  {
      if ($refundRequest->status !== RefundRequest::STATUS_PENDING) {
          return response()->json([
              'notify' => ['type' => 'error', 'message' => 'This refund request has already been processed.'],
          ], 422);
      }

      $refundRequest->update([
          'status'      => RefundRequest::STATUS_DECLINED,
          'approved_by' => auth()->id(),
          'resolved_at' => now(),
      ]);

      return response()->json([
          'notify' => ['type' => 'success', 'message' => 'Refund has been declined.'],
      ]);
  }

  /**
   * Proforma (quotation) invoices for sponsors with outstanding balances.
   */
  private function buildProformas(): array
  {
      $summary = array_values(array_filter(
          $this->bills->planSummary(),
          fn (array $row) => ($row['balance'] ?? 0) > 0,
      ));

      return collect($summary)->map(function (array $row) {
          $plan = $row['plan'];

          return [
              'plan_id' => $row['plan_id'],
              'plan_name' => $plan?->name ?? 'Unknown plan',
              'bills' => (int) $row['bills'],
              'covered' => (float) $row['covered'],
              'payable' => (float) $row['payable'],
              'paid' => (float) $row['paid'],
              'balance' => (float) $row['balance'],
              'quote_no' => 'PF-' . $row['plan_id'],
          ];
      })->values()->all();
  }

  /**
   * Modal form for raising an ad-hoc "misc" charge — a service that isn't
   * registered in the service catalogue.
   */
  public function miscChargeForm(Patient $patient)
  {
      return view('billing.misc-charge', [
          'patient'     => $patient->loadMissing('user'),
          'admissionId' => request('admission_id'),
      ]);
  }

  /**
   * Modal listing the patient's invoices (one per bill_ref) with print links.
   */
  public function invoicesForm(Patient $patient)
  {
      $admissionId = request('admission_id');

      $invoices = Billing::query()
          ->where('user_id', $patient->id)
          ->when($admissionId, fn ($q) => $q->where('admission_id', $admissionId))
          ->whereNotIn('status', [Billing::STATUS_VOID])
          ->orderByDesc('created_at')
          ->get()
          ->groupBy(fn (Billing $b) => $b->bill_ref ?: ('no-ref-' . $b->id))
          ->map(function ($rows) {
              $first = $rows->first();

              return [
                  'bill_ref' => $first->bill_ref,
                  'date'     => $rows->min('created_at'),
                  'items'    => $rows->count(),
                  'services' => $rows->pluck('service')->filter()->unique()->take(3)->implode(', '),
                  'total'    => round($rows->sum(fn (Billing $b) => (float) ($b->payable_amount ?? $b->amount)), 2),
              ];
          })
          ->sortByDesc('date')
          ->values();

      return view('billing.partials.patient-invoices', [
          'patient'   => $patient->loadMissing('user'),
          'invoices'  => $invoices,
          'admissionId' => $admissionId,
      ]);
  }

  public function storeMiscCharge(Request $request, Patient $patient)
  {
      $validated = $request->validate([
          'description' => 'required|string|max:255',
          'amount'      => 'required|numeric|min:0.01',
      ]);

      // The patient stands in as the serviceable so service_id stays non-null;
      // createCharge falls back to options.label since Patient has no ->name.
      app(BillingService::class)->createCharge(
          $patient,
          'misc',
          'MISC-' . $patient->id . '-' . now()->timestamp,
          $patient,
          1,
          [
              'label'       => $validated['description'],
              'breakdown'   => PriceBreakdown::selfPay((float) $validated['amount']),
              'admission_id' => $request->integer('admission_id') ?: null,
          ]
      );

      return back()->with('success', 'Misc charge added for ' . $validated['description'] . '.');
  }
}
