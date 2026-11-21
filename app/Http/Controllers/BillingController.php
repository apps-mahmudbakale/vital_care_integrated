<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\OphthalmologyProcedure;
use App\Models\Billing;
use App\Models\Laboratory;
use App\Models\Radiology;
use App\Models\Speciality;
use App\Models\DrugRequest;
use App\Models\Payment;
use App\Models\CashPoint;
use App\Models\Patient;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use App\Services\ServiceRequestHandler;
use Illuminate\Support\Str;

class BillingController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    $billings = Billing::with(['patient.user', 'user'])->latest()->paginate(20);
    return view('billing.index', compact('billings'));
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
}
