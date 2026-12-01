<?php

namespace App\Http\Controllers;

use App\Models\CashPoint;
use App\Models\Patient;
use App\Models\PaymentMethod;
use App\Models\RefundRequest;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function fund(Request $request, Patient $patient)
    {
        $request->validate([
            'amount'            => 'required|numeric|min:1',
            'cashpoint_id'      => 'nullable|exists:cash_points,id',
            'payment_method'    => 'required|string',
            'notes'             => 'nullable|string|max:500',
        ]);

        // Ensure wallet exists
        $wallet = Wallet::firstOrCreate(
            ['patient_id' => $patient->id],
            ['balance' => 0]
        );

        $amount = (float) $request->amount;

        // Credit wallet
        $wallet->increment('balance', $amount);

        // Record transaction
        WalletTransaction::create([
            'wallet_id'          => $wallet->id,
            'transaction_type'   => 'credit',
            'transaction_amount' => $amount,
            'transaction_id'     => 'WF-' . strtoupper(Str::random(10)),
            'cashpoint_id'       => $request->cashpoint_id,
            'payment_method'     => $request->payment_method,
            'notes'              => $request->notes,
            'recorded_by'        => auth()->id(),
        ]);

        return back()->with('success', '₦' . number_format($amount, 2) . ' funded to wallet successfully.');
    }

    public function setLimit(Request $request, Patient $patient)
    {
        $request->validate([
            'credit_limit'      => 'required|numeric|min:0',
            'credit_expires_at' => 'nullable|date|after:today',
        ]);

        $wallet = Wallet::firstOrCreate(
            ['patient_id' => $patient->id],
            ['balance' => 0, 'credit_limit' => 0, 'credit_used' => 0]
        );

        $wallet->update([
            'credit_limit'      => (float) $request->credit_limit,
            'credit_expires_at' => $request->credit_expires_at ?: null,
        ]);

        return back()->with('success', 'Credit limit updated to ₦' . number_format($request->credit_limit, 2) . '.');
    }

    public function settleCredit(Request $request, Patient $patient)
    {
        $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'cashpoint_id'   => 'nullable|exists:cash_points,id',
            'payment_method' => 'required|string',
            'notes'          => 'nullable|string|max:500',
        ]);

        $wallet = Wallet::where('patient_id', $patient->id)->firstOrFail();

        $amount = min((float) $request->amount, (float) $wallet->credit_used);

        if ($amount <= 0) {
            return back()->with('error', 'No outstanding credit to settle.');
        }

        $wallet->decrement('credit_used', $amount);

        WalletTransaction::create([
            'wallet_id'          => $wallet->id,
            'transaction_type'   => 'credit_settlement',
            'transaction_amount' => $amount,
            'transaction_id'     => 'CS-' . strtoupper(Str::random(10)),
            'cashpoint_id'       => $request->cashpoint_id,
            'payment_method'     => $request->payment_method,
            'notes'              => $request->notes ?: 'Credit settlement',
            'recorded_by'        => auth()->id(),
        ]);

        return back()->with('success', '₦' . number_format($amount, 2) . ' credit settled successfully.');
    }

    public function refundForm(Patient $patient)
    {
        $wallet = $patient->wallet;

        return view('billing.partials.refund-request', compact('patient', 'wallet'));
    }

    public function refund(Request $request, Patient $patient)
    {
        $wallet = Wallet::where('patient_id', $patient->id)->firstOrFail();
        $available = (float) $wallet->balance;

        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $available,
            'notes'  => 'nullable|string|max:500',
        ]);

        RefundRequest::create([
            'patient_id'   => $patient->id,
            'wallet_id'    => $wallet->id,
            'amount'       => (float) $request->amount,
            'status'       => RefundRequest::STATUS_PENDING,
            'notes'        => $request->notes,
            'requested_by' => auth()->id(),
            'branch_id'    => $patient->branch_id ?? session('active_branch_id'),
        ]);

        return response()->json([
            'notify' => [
                'type' => 'success',
                'message' => 'Refund request submitted for approval.',
            ],
            'reload' => true,
        ]);
    }

    public function transactions(Patient $patient)
    {
        $wallet = $patient->wallet;
        $transactions = $wallet
            ? $wallet->transactions()->with('cashPoint')->latest()->paginate(20)
            : collect();

        return view('patients.wallet-transactions', compact('patient', 'wallet', 'transactions'));
    }
}
