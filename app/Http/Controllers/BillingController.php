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
use App\Services\Billing\SponsorSettlementService;
use App\Services\ServiceRequestHandler;
use Illuminate\Support\Str;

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
    $billings = Billing::with(['patient.user', 'user'])->latest()->paginate(20);

    $filters = $request->only(['branch_id', 'patient_id', 'plan_id', 'page']);

    $creditorFilters = [
      'branch_id' => $request->input('creditor_branch_id'),
      'patient_id' => $request->input('creditor_patient_id'),
      'plan_id' => $request->input('creditor_plan_id'),
      'page' => $request->input('creditor_page'),
    ];

    return view('billing.index', [
      'billings' => $billings,
      // Cynox's /billing/debtors/private equivalent.
      'debtors' => $this->bills->privateDebtors($filters),
      // Patient wallet credits plus sponsor plans in credit.
      'creditors' => $this->bills->creditors($creditorFilters),
      'branches' => Branch::orderBy('name')->get(),
      'patients' => Patient::with('user')->get()->sortBy(
        fn (Patient $patient) => strtolower(trim(($patient->user->firstname ?? '') . ' ' . ($patient->user->lastname ?? '')))
      )->values(),
      'plans' => HmoPlan::orderBy('name')->get(),
      'newPaymentUrl' => route('app.billing.new-payment'),
      'billingTabUrls' => [
        'insurance-debtors' => route('app.insurance.debtors.tab'),
        'review' => route('app.insurance.bills.tab', ['mode' => BillQueryService::MODE_REVIEW]),
        'insurance-bills' => route('app.insurance.bills.tab', ['mode' => BillQueryService::MODE_INSURANCE]),
        'refunds' => route('app.billing.refunds'),
      ],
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
      $patient = $billing->patient ?? null;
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
                  $patient = $billings->first()?->patient;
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
                  $patient = $billings->first()?->patient;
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

      return redirect()->back()->with('success', 'Payment processed successfully.');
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
      $payment = Payment::where('bill_ref', $ref)->latest()->first();
      
      // If payment not found by ref (e.g. bulk), assume full amount paid or try to find by item's ref
      if (!$payment && $billing->bill_ref) {
           $payment = Payment::where('bill_ref', $billing->bill_ref)->latest()->first();
      }
      
      return view('billing.receipt', compact('items', 'billing', 'amount', 'payment', 'ref'));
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

    $patientBalances = [];
    foreach ($patients as $patient) {
      $keys = array_values(array_unique([$patient->id, $patient->user_id]));
      $patientBalances[$patient->id] = round(Billing::query()
        ->unsettled()
        ->whereIn('user_id', $keys)
        ->get()
        ->sum(fn (Billing $bill) => $bill->outstanding()), 2);
    }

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
      'planBalances' => $planBalances,
      'selectedPatientId' => $selectedPatientId,
      'selectedPlanId' => $selectedPlanId,
      'activeTab' => $selectedPlanId ? 'plan' : 'patient',
    ]);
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

    \DB::transaction(function () use ($patient, $keys, $method, $reference, $notes, $validated, &$remaining) {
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

    return response()->json([
      'notify' => [
        'type' => 'success',
        'message' => '₦' . number_format($amount, 2) . ' received. ₦' . number_format($applied, 2) . ' applied to outstanding bills.',
      ],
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
}
