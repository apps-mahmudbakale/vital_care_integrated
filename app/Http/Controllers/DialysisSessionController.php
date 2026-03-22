<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\DialysisSession;

class DialysisSessionController extends Controller
{
    public function show(DialysisSession $dialysisSession)
    {
        $dialysisSession->load(['patient.user', 'dialysis', 'user']);
        $patient = $dialysisSession->patient;

        $wallet_balance = $patient->wallet ? $patient->wallet->balance : 0;

        $outstanding_balance = \App\Models\Billing::where('user_id', $patient->id)
            ->where('status', 0)
            ->sum('amount');

        return view('dialysis.show', compact('dialysisSession', 'patient', 'wallet_balance', 'outstanding_balance'));
    }
}
