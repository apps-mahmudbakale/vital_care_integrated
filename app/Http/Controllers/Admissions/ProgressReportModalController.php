<?php

namespace App\Http\Controllers\Admissions;

use App\Http\Controllers\Controller;
use App\Livewire\Admissions\ProgressReportModal;
use App\Models\Admission;
use App\Models\Diagnosis;
use App\Models\ICD10;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\ProgressReport;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\VitalReading;
use App\Services\ServiceRequestHandler;
use Illuminate\Http\Request;
use Livewire\Livewire;

class ProgressReportModalController extends Controller
{
    public function show(Admission $admission)
    {
        $vitalReferences = VitalReading::where('patient_id', $admission->patient->id)
            ->whereDate('created_at', today())
            ->latest()
            ->get()
            ->unique('vital_reference_id');
        $icds = ICD10::all();
        return view('livewire.admissions.progress-report-modal', compact('admission', 'vitalReferences', 'icds'));
    }


    public function store(Request $request, Admission $admission)
    {
        ProgressReport::create([
            'admission_id' => $admission->id,
            'user_id' => auth()->user()->id,
            'note' => $request->progress_note,
            'treatment_plan' => $request->treatment_plan
        ]);

        // Save Diagnoses
        if ($request->has('diagnoses')) {
            foreach ($request->diagnoses as $diag) {
                // dd($diag['notes']);
                if (isset($diag['icd_10_id']) && filled($diag['icd_10_id'])) {
                    Diagnosis::create([
                        'patient_id' => $admission->patient->id,
                        'presenting_complain' => 'N/A',
                        'treatment_plan' => 'N/A',
                        'icd_10_id' => $diag['icd_10_id'],
                        'notes' => $diag['notes'] ?? '',
                        'status' => $diag['status'] ?? 'provisional',
                        'user_id' => auth()->user()->id,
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
                            'patient_id' => $admission->patient->id,
                            'test_id' => $inv['id'],
                            'user_id' => auth()->user()->id,
                            'request_note' => $inv['notes'] ?? '',
                            'request_ref' => $billRef,
                            'priority' => $inv['priority'] ?? 'Regular',
                            'status' => $inv['status'] ?? 'Pending',
                        ]);
                        $test = LabTest::find($inv['id']);
                        $serviceHandler->handleServiceRequest(
                            $test->name,
                            $admission->patient->id,
                            'laboratory',
                            $billRef,
                            1
                        );
                    }
                    if($inv['type'] == 'radiology') {
                        RadiologyRequest::create([
                            'patient_id' => $admission->patient->id,
                            'radiology_test_id' => $inv['id'],
                            'user_id' => auth()->user()->id,
                            'request_note' => $inv['notes'] ?? '',
                            'request_ref' => $billRef,
                            'priority' => $inv['priority'] ?? 'Regular',
                            'status' => $inv['status'] ?? 'Pending',
                        ]);
                        $test = RadiologyTest::find($inv['id']);
                        $serviceHandler->handleServiceRequest(
                            $test->name,
                            $admission->patient->id,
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
                        'patient_id' => $admission->patient->id,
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
                        'user_id' => auth()->user()->id,
                        'bill_ref' => $billRef ?? str()->random(6), // Reuse billRef if available or create new
                    ]);
                }
            }
        }
        return redirect()->back()->with('success', 'Clinical charting completed successfully.');
    }

    public function details(ProgressReport $progress)
    {
        return view('livewire.admissions.progress-details', compact('progress'));
    }


}
