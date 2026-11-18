<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use App\Models\Billing;
use Illuminate\Http\Request;
use App\Models\VitalReading;
use App\Models\Diagnosis;
use App\Models\InvestigationOrder;
use App\Models\DrugRequest;
use App\Models\LabTest;
use App\Models\RadiologyTest;
use App\Models\ICD10;
use App\Models\ProcedureOrder;
use App\Services\ServiceRequestHandler;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;

class CheckInController extends Controller
{
    public function printChart(CheckIn $checkIn)
    {
        $patient = $checkIn->patient;
        $vitals = \App\Models\VitalReading::where('patient_id', $patient->id)
            ->whereDate('created_at', $checkIn->created_at->toDateString())
            ->with('reference')
            ->get();
        $diagnoses = $checkIn->diagnoses()->with('icd10')->get();
        $labRequests = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhereNull('check_in_id')->whereDate('created_at', $checkIn->created_at->toDateString());
            })
            ->with('test')
            ->get();
        $radiologyRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhereNull('check_in_id')->whereDate('created_at', $checkIn->created_at->toDateString());
            })
            ->with('test')
            ->get();
        $drugRequests = $checkIn->drugRequests()->with(['drug', 'generic'])->get();
        $procedures = \App\Models\ProcedureOrder::where('check_in_id', $checkIn->id)
            ->with(['procedure', 'icd10'])
            ->get();

        return view('checkins.print', compact('checkIn', 'patient', 'vitals', 'diagnoses', 'labRequests', 'radiologyRequests', 'drugRequests', 'procedures'));
    }

    public function viewChart(CheckIn $checkIn)
    {
        $patient = $checkIn->patient;
        $vitals = \App\Models\VitalReading::where('patient_id', $patient->id)
            ->whereDate('created_at', $checkIn->created_at->toDateString())
            ->with('reference')
            ->get();
        $diagnoses = $checkIn->diagnoses()->with('icd10')->get();
        $labRequests = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhereNull('check_in_id')->whereDate('created_at', $checkIn->created_at->toDateString());
            })
            ->with('test')
            ->get();
        $radiologyRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhereNull('check_in_id')->whereDate('created_at', $checkIn->created_at->toDateString());
            })
            ->with('test')
            ->get();
        $drugRequests = $checkIn->drugRequests()->with(['drug', 'generic'])->get();
        $procedures = \App\Models\ProcedureOrder::where('check_in_id', $checkIn->id)
            ->with(['procedure', 'icd10'])
            ->get();

        return view('checkins.view', compact('checkIn', 'patient', 'vitals', 'diagnoses', 'labRequests', 'radiologyRequests', 'drugRequests', 'procedures'));
    }

    public function complaint(CheckIn $checkIn)
    {
        // Gate: consultation fee must be paid before charting can begin
        if ($checkIn->appointment_id) {
            $unpaidConsultation = Billing::where('user_id', $checkIn->patient_id)
                ->where('service', 'like', 'consultation:%')
                ->where('bill_ref', 'like', 'CONSULT-' . $checkIn->appointment_id . '-%')
                ->where('status', \App\Models\Billing::STATUS_UNPAID)
                ->exists();

            if ($unpaidConsultation) {
                return redirect()->back()->with(
                    'error',
                    'Consultation fee has not been paid. Please clear the outstanding bill before charting.'
                );
            }
        }

        $currentStep = 1;
        $totalSteps = 6;
        $patient = $checkIn->patient;
        $vitalReferences = VitalReading::where('patient_id', $patient->id)
            ->whereDate('created_at', today())
            ->latest()
            ->get()
            ->unique('vital_reference_id');
        $icds = ICD10::all();
        $readOnly = request()->boolean('view') || ($checkIn->status === 'completed' && !$this->withinEditWindow($checkIn));

        // Existing chart data for pre-population on edit
        $existingDiagnoses   = $checkIn->diagnoses()->with('icd10')->get();
        $existingLabRequests = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhere(function($q2) use ($checkIn) {
                      $q2->whereNull('check_in_id')
                         ->whereDate('created_at', $checkIn->created_at->toDateString());
                  });
            })->with('test')->get();
        $existingRadRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->where(function($q) use ($checkIn) {
                $q->where('check_in_id', $checkIn->id)
                  ->orWhere(function($q2) use ($checkIn) {
                      $q2->whereNull('check_in_id')
                         ->whereDate('created_at', $checkIn->created_at->toDateString());
                  });
            })->with('test')->get();
        $existingDrugRequests = $checkIn->drugRequests()->with(['drug', 'generic'])->get();
        $existingProcedures  = \App\Models\ProcedureOrder::where('check_in_id', $checkIn->id)
            ->with(['procedure', 'icd10'])->get();

        // Plain-text versions for Trix pre-population (rich text stored as HTML via HasRichText)
        $existingComplaint     = $checkIn->presenting_complaint ? $checkIn->presenting_complaint->toHtml() : '';
        $existingTreatmentPlan = $checkIn->treatment_plan ? $checkIn->treatment_plan->toHtml() : '';

        return view('checkins.complaint', compact(
            'checkIn', 'currentStep', 'totalSteps', 'icds', 'vitalReferences', 'readOnly',
            'existingDiagnoses', 'existingLabRequests', 'existingRadRequests',
            'existingDrugRequests', 'existingProcedures',
            'existingComplaint', 'existingTreatmentPlan'
        ));
    }

    private function withinEditWindow(CheckIn $checkIn): bool
    {
        if (!$checkIn->charted_at) return false;
        return now()->diffInHours($checkIn->charted_at, false) <= 3;
    }

    public function storeCharting(Request $request, CheckIn $checkIn)
    {

        // dd($request->all());
        // Update CheckIn rich text fields
        $checkIn->presenting_complaint = $request->presenting_complaint;
        $checkIn->treatment_plan = $request->treatment_plan;
        $checkIn->save();

        $patient = $checkIn->patient;
        $userId = auth()->id();

        // Save Vitals
        if ($request->has('vitalsData')) {
            foreach ($request->vitalsData as $refId => $value) {
                if (filled($value)) {
                    VitalReading::create([
                        'patient_id' => $patient->id,
                        'check_in_id' => $checkIn->id,
                        'vital_reference_id' => $refId,
                        'value' => $value,
                        'user_id' => $userId,
                    ]);
                }
            }
        }

        // Save Diagnoses
        if ($request->has('diagnoses')) {
            foreach ($request->diagnoses as $diag) {
                // dd($diag['notes']);
                if (isset($diag['icd_10_id']) && filled($diag['icd_10_id'])) {
                    Diagnosis::create([
                        'patient_id' => $patient->id,
                        'check_in_id' => $checkIn->id,
                        'icd_10_id' => $diag['icd_10_id'],
                        'notes' => $diag['notes'] ?? '',
                        'presenting_complain' => $request->presenting_complaint,
                        'status' => $diag['status'] ?? 'provisional',
                        'treatment_plan' => $request->treatment_plan,
                        'user_id' => $userId,
                    ]);
                }
            }
        }

        // Save Investigations
        if ($request->has('investigations')) {
            $serviceHandler = new ServiceRequestHandler();
             $billRef = str()->random(6);
            foreach ($request->investigations as $inv) {
                // dd($inv['type']);
                if (isset($inv['id']) && filled($inv['id'])) {
                    if($inv['type'] == 'lab') {
                        LabRequest::create([
                            'patient_id' => $patient->id,
                            'check_in_id' => $checkIn->id,
                            'test_id' => $inv['id'],
                            'user_id' => $userId,
                            'request_note' => $inv['notes'] ?? '',
                            'request_ref' => $billRef,
                            'priority' => $inv['priority'] ?? 'Regular',
                            'status' => $inv['status'] ?? 'Pending',
                        ]);
                        $test = LabTest::find($inv['id']);
                        $serviceHandler->handleServiceRequest(
                            $test->name, 
                            $patient->id, 
                            'laboratory',
                            $billRef,
                            1
                        );
                    }
                    if($inv['type'] == 'radiology') {
                        RadiologyRequest::create([
                            'patient_id' => $patient->id,
                            'check_in_id' => $checkIn->id,
                            'radiology_test_id' => $inv['id'],
                            'user_id' => $userId,
                            'request_note' => $inv['notes'] ?? '',
                            'request_ref' => $billRef,
                            'priority' => $inv['priority'] ?? 'Regular',
                            'status' => $inv['status'] ?? 'Pending',
                        ]);
                        $test = RadiologyTest::find($inv['id']);
                        $serviceHandler->handleServiceRequest(
                            $test->name, 
                            $patient->id, 
                            'radiology',
                            $billRef,
                            1
                        );
                    }
                }
            }
        }

        // Save Prescriptions as Drug Requests
        if ($request->has('prescriptions')) {
            foreach ($request->prescriptions as $pres) {
                if ((isset($pres['drug_id']) && filled($pres['drug_id'])) || (isset($pres['generic_name']) && filled($pres['generic_name']))) {
                    \App\Models\DrugRequest::create([
                        'patient_id' => $patient->id,
                        'check_in_id' => $checkIn->id,
                        'drug_id' => filled($pres['drug_id']) ? $pres['drug_id'] : null,
                        'generic_id' => $pres['generic_name'] ?? null,
                        'store_id' => $pres['store_id'] ?? null,
                        'quantity' => 1, // Default to 1 as quantity isn't in the form explicitly, or derive from dosage? Form doesn't have quantity.
                        'dosage' => $pres['dosage'] ?? '',
                        'frequency' => $pres['frequency'] ?? '',
                        'duration' => $pres['duration'] ?? '',
                        'duration_unit' => $pres['duration_unit'] ?? '',
                        'notes' => $pres['notes'] ?? '',
                        'instruction' => $pres['notes'] ?? '', // Mirror notes to instruction for now
                        'status' => 'pending',
                        'user_id' => $userId,
                        'bill_ref' => $billRef ?? str()->random(6), // Reuse billRef if available or create new
                    ]);
                }
            }
        }

        // Save Procedures
        if ($request->has('procedures')) {
            foreach ($request->procedures as $proc) {
                if (isset($proc['procedure_id']) && filled($proc['procedure_id'])) {
                    ProcedureOrder::create([
                        'check_in_id' => $checkIn->id,
                        'patient_id' => $patient->id,
                        'procedure_id' => $proc['procedure_id'],
                        'icd_10_id' => $proc['icd_10_id'] ?? null,
                        'notes' => $proc['notes'] ?? '',
                        'user_id' => $userId,
                    ]);
                }
            }
        }

        $checkIn->update([
            'status'     => 'completed',
            'charted_at' => now(),
        ]);
        $checkIn->appointment()->update([
            'status' => 'completed',
        ]);

        return redirect()->back()->with('success', 'Clinical charting completed successfully.');
    }
    public function getDrugsByStore($store)
    {
        // For now, we return all drugs as the relationship isn't defined yet.
        // In the future, this query should be filtered by the store's inventory.
        
        // Fetch generics from DrugGeneric table
        $genericDrugs = \App\Models\DrugGeneric::select('id', 'name')->get();

        $brands = \App\Models\Drug::select('id', 'name')->get();

        return response()->json([
            'generics' => $genericDrugs,
            'brands' => $brands
        ]);
    }
}
