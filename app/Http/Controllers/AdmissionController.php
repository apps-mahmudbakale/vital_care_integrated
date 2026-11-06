<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\Bed;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'admitted');
        $search = $request->get('search', '');
        $ward_id = $request->get('ward_id', '');
        
        $query = Admission::with(['patient.user', 'ward', 'bed']);
        
        // Filter by status
        if ($status === 'discharged') {
            $query->where('status', 'discharged');
        } else {
            $query->where('status', 'admitted');
        }
        
        // Search by patient name or hospital number
        if ($search) {
            $query->whereHas('patient', function($q) use ($search) {
                $q->whereHas('user', function($sub) use ($search) {
                    $sub->where('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%");
                })->orWhere('hospital_no', 'like', "%{$search}%");
            });
        }
        
        // Filter by ward
        if ($ward_id) {
            $query->where('ward_id', $ward_id);
        }
        
        $admissions = $query->latest('admitted_at')->paginate(20);
        $wards = Ward::orderBy('name')->get();
        
        return view('admissions.index', compact('admissions', 'wards', 'status', 'search', 'ward_id'));
    }

    public function create(Patient $patient)
    {
        $wards = Ward::with(['beds' => function($query) {
            $query->where('status', 'available');
        }])->get();
        return view('admissions.create', compact('patient', 'wards'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_id' => 'required|exists:beds,id',
            'reason' => 'nullable|string',
        ]);

        $admission = Admission::create([
            'patient_id' => $validated['patient_id'],
            'ward_id' => $validated['ward_id'],
            'bed_id' => $validated['bed_id'],
            'reason' => $validated['reason'] ?? null,
            'status' => 'admitted',
            'admitted_at' => now(),
        ]);

        // Update bed status
        $bed = Bed::find($validated['bed_id']);
        $bed->update(['status' => 'occupied']);

        // Charge the first day's bed fee immediately on admission
        $this->chargeBedFeeForDate($admission, now());

        return redirect()->route('app.admissions.show', $admission->id)->with('success', 'Patient admitted successfully.');
    }

    public function show(Admission $admission)
    {
        $admission->load(['patient.user', 'patient.religion', 'patient.hmo', 'ward', 'bed', 'nursingTasks', 'nursingNotes.user', 'progressReports.user']);
        $patient = $admission->patient;
        
        // Replicating patient profile data
        $outstanding_balance = \App\Models\Billing::where('user_id', $patient->id)->where('status', 0)->sum('amount');
        $wallet_balance = $patient->wallet ? $patient->wallet->balance : 0;
        
        return view('admissions.show', compact('admission', 'patient', 'outstanding_balance', 'wallet_balance'));
    }

    public function destroy(Admission $admission)
    {
        $admission->load('bed');

        // Charge any unbilled days between last billed date and today (inclusive)
        $admittedAt  = $admission->admitted_at->startOfDay();
        $dischargeAt = now()->startOfDay();

        $current = $admittedAt->copy();
        while ($current->lte($dischargeAt)) {
            $this->chargeBedFeeForDate($admission, $current->copy());
            $current->addDay();
        }

        // Mark discharged and free the bed
        $admission->update([
            'status'        => 'discharged',
            'discharged_at' => now(),
        ]);

        if ($admission->bed) {
            $admission->bed->update(['status' => 'available']);
        }

        return redirect()->route('app.admissions.index')
            ->with('success', 'Patient discharged successfully. All bed fees have been billed.');
    }

    /**
     * Charge a single day's bed fee for an admission, skipping if already billed.
     */
    private function chargeBedFeeForDate(Admission $admission, \Carbon\Carbon $date): void
    {
        $bed = $admission->bed;
        if (!$bed || !$bed->price) {
            return;
        }

        $billRef = 'BED-CHARGE-' . $admission->id . '-' . $date->format('Ymd');

        if (\App\Models\Billing::where('bill_ref', $billRef)->exists()) {
            return; // Already billed for this day
        }

        \App\Models\Billing::create([
            'service'    => 'bed:' . $bed->name,
            'service_id' => $bed->id,
            'user_id'    => $admission->patient_id,
            'quantity'   => 1,
            'amount'     => $bed->price,
            'bill_ref'   => $billRef,
            'payer_id'   => $admission->patient_id,
            'branch_id'  => $admission->branch_id,
            'status'     => 0,
        ]);
    }
}
