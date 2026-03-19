<?php

namespace App\Http\Controllers;

use App\Models\DialysisSession;

class DialysisSessionController extends Controller
{
    public function show(DialysisSession $dialysisSession)
    {
        $dialysisSession->load(['patient.user', 'dialysis', 'user']);
        $patient = $dialysisSession->patient;

        $wallet_balance = $patient->billings()
            ->where('type', 'credit')
            ->sum('amount') - $patient->billings()->where('type', 'debit')->sum('amount');

        $outstanding_balance = $patient->billings()
            ->whereNull('paid_at')
            ->where('type', 'debit')
            ->sum('amount');

        return view('dialysis.show', compact('dialysisSession', 'patient', 'wallet_balance', 'outstanding_balance'));
    }
}
