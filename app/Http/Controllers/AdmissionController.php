<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\Bed;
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
}
