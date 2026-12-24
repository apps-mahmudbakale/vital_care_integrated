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
use App\Services\ChartingService;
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
        $ophthalmology = \App\Models\OphthalmologyRecord::where('check_in_id', $checkIn->id)
            ->latest()->first();

        return view('checkins.print', compact('checkIn', 'patient', 'vitals', 'diagnoses', 'labRequests', 'radiologyRequests', 'drugRequests', 'procedures', 'ophthalmology'));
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
        $ophthalmology = \App\Models\OphthalmologyRecord::where('check_in_id', $checkIn->id)
            ->latest()->first();

        return view('checkins.view', compact('checkIn', 'patient', 'vitals', 'diagnoses', 'labRequests', 'radiologyRequests', 'drugRequests', 'procedures', 'ophthalmology'));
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
        $totalSteps = 7;
        $patient = $checkIn->patient;
        $vitalReferences = VitalReading::where('patient_id', $patient->id)
            ->whereDate('created_at', today())
            ->latest()
            ->get()
            ->unique('vital_reference_id');
        $icds = ICD10::all();
        $readOnly = request()->boolean('view')
            || ($checkIn->status === 'completed' && !$this->withinEditWindow($checkIn))
            || !auth()->user()->can('chart-patients');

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
        $existingOphthalmology = \App\Models\OphthalmologyRecord::where('check_in_id', $checkIn->id)
            ->latest()->first();

        // Plain-text versions for Trix pre-population (rich text stored as HTML via HasRichText)
        $existingComplaint     = $checkIn->presenting_complaint ? $checkIn->presenting_complaint->toHtml() : '';
        $existingFindings      = $checkIn->findings ? $checkIn->findings->toHtml() : '';
        $existingTreatmentPlan = $checkIn->treatment_plan ? $checkIn->treatment_plan->toHtml() : '';

        return view('checkins.complaint', compact(
            'checkIn', 'currentStep', 'totalSteps', 'icds', 'vitalReferences', 'readOnly',
            'existingDiagnoses', 'existingLabRequests', 'existingRadRequests',
            'existingDrugRequests', 'existingProcedures',
            'existingComplaint', 'existingFindings', 'existingTreatmentPlan', 'existingOphthalmology'
        ));
    }

    private function withinEditWindow(CheckIn $checkIn): bool
    {
        if (!$checkIn->charted_at) return false;
        return now()->diffInHours($checkIn->charted_at, false) <= 3;
    }

    public function storeCharting(Request $request, CheckIn $checkIn)
    {
        app(ChartingService::class)->store($checkIn, $request->all());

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
