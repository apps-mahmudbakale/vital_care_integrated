<?php

namespace App\Http\Controllers;

use App\Models\DentalRecord;
use App\Models\DentalProcedure;
use App\Models\DentalPrescription;
use App\Models\Patient;
use Illuminate\Http\Request;

class DentalController extends Controller
{
    public function index()
    {
        $records = DentalRecord::with(['patient', 'user'])->latest()->paginate(20);
        return view('dental.index', compact('records'));
    }

    public function create()
    {
        $procedures = DentalProcedure::where('is_active', true)->get();
        return view('dental.create', compact('procedures'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date',
            'chief_complaint' => 'nullable|string',
            'intraoral_examination' => 'nullable|string',
            'extraoral_examination' => 'nullable|string',
            'periodontal_status' => 'nullable|string',
            'occlusion' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'treatment_plan' => 'nullable|string',
            'radiographs' => 'nullable|string',
            'medications' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'procedures' => 'nullable|array',
            'prescriptions' => 'nullable|array',
        ]);

        $record = DentalRecord::create([
            'patient_id' => $validated['patient_id'],
            'branch_id' => session('active_branch_id'),
            'user_id' => auth()->id(),
            ...$validated,
        ]);

        // Add procedures
        if ($request->has('procedures')) {
            foreach ($request->procedures as $procedureId) {
                $record->proceduresPerformed()->create([
                    'procedure_id' => $procedureId,
                ]);
            }
        }

        // Add prescriptions
        if ($request->has('prescriptions')) {
            foreach ($request->prescriptions as $prescription) {
                $record->prescriptions()->create($prescription);
            }
        }

        return redirect()->route('app.patients.show', $validated['patient_id'])
            ->with('success', 'Dental record created successfully.');
    }

    public function show(DentalRecord $record)
    {
        $record->load(['patient', 'user', 'proceduresPerformed.procedure', 'prescriptions']);
        return view('dental.show', compact('record'));
    }

    public function edit(DentalRecord $record)
    {
        $procedures = DentalProcedure::where('is_active', true)->get();
        $record->load(['proceduresPerformed', 'prescriptions']);
        return view('dental.edit', compact('record', 'procedures'));
    }

    public function update(Request $request, DentalRecord $record)
    {
        $validated = $request->validate([
            'visit_date' => 'required|date',
            'chief_complaint' => 'nullable|string',
            'intraoral_examination' => 'nullable|string',
            'extraoral_examination' => 'nullable|string',
            'periodontal_status' => 'nullable|string',
            'occlusion' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'treatment_plan' => 'nullable|string',
            'radiographs' => 'nullable|string',
            'medications' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
        ]);

        $record->update($validated);

        return redirect()->route('dental.show', $record->id)
            ->with('success', 'Dental record updated successfully.');
    }

    public function destroy(DentalRecord $record)
    {
        $record->delete();
        return redirect()->route('dental.index')
            ->with('success', 'Dental record deleted successfully.');
    }
}
