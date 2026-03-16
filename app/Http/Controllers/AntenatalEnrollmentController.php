<?php

namespace App\Http\Controllers;

use App\Models\AntenatalEnrollment;
use App\Models\Patient;
use Illuminate\Http\Request;

class AntenatalEnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'active');
        $search = $request->get('search', '');
        $package_id = $request->get('package_id', '');

        $query = AntenatalEnrollment::with(['patient.user', 'package']);

        if ($status === 'active') {
            $query->where('is_active', true);
        } else {
            $query->where('is_active', false);
        }

        if ($search) {
            $query->whereHas('patient.user', function($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            })->orWhereHas('patient', function($q) use ($search) {
                $q->where('hospital_no', 'like', "%{$search}%");
            });
        }

        if ($package_id) {
            $query->where('antenatal_package_id', $package_id);
        }

        $enrollments = $query->latest()->paginate(20);
        $packages = \App\Models\AntenatalPackage::all();

        return view('antenatal.index', compact('enrollments', 'status', 'search', 'package_id', 'packages'));
    }

    public function show(AntenatalEnrollment $antenatal_enrollment)
    {
        $antenatal_enrollment->load(['patient.user', 'patient.religion', 'patient.hmo', 'package.items.itemable']);
        $patient = $antenatal_enrollment->patient->user; // patient->user is the User model record
        $patient_record = $antenatal_enrollment->patient; // patient is the Patient model record
        
        $outstanding_balance = \App\Models\Billing::where('user_id', $patient_record->id)->where('status', 0)->sum('amount');
        $wallet_balance = $patient_record->wallet ? $patient_record->wallet->balance : 0;

        return view('antenatal.show', [
            'enrollment' => $antenatal_enrollment,
            'patient' => $patient,
            'patient_record' => $patient_record,
            'outstanding_balance' => $outstanding_balance,
            'wallet_balance' => $wallet_balance
        ]);
    }
}
