<?php

namespace App\Http\Controllers;

use App\Models\OphthalmologyRecord;
use App\Models\OphthalmologyProcedure;
use App\Models\OphthalmologyPrescription;
use App\Models\Patient;
use Illuminate\Http\Request;

class OphthalmologyController extends Controller
{
    public function index()
    {
        $records = OphthalmologyRecord::with(['patient', 'user'])->latest()->paginate(20);
        return view('ophthalmology.index', compact('records'));
    }

    public function create()
    {
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        return view('ophthalmology.create', compact('procedures'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'visit_date' => 'required|date',
            'chief_complaint' => 'nullable|string',
            'va_od' => 'nullable|string',
            'va_os' => 'nullable|string',
            'va_ou' => 'nullable|string',
            'refraction_od' => 'nullable|string',
            'refraction_os' => 'nullable|string',
            'iop_od' => 'nullable|numeric',
            'iop_os' => 'nullable|numeric',
            'slit_lamp_findings' => 'nullable|string',
            'fundus_examination' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'treatment_plan' => 'nullable|string',
            'medications' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'procedures' => 'nullable|array',
            'prescriptions' => 'nullable|array',
        ]);

        $record = OphthalmologyRecord::create([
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
            ->with('success', 'Ophthalmology record created successfully.');
    }

    public function show(OphthalmologyRecord $record)
    {
        $record->load(['patient', 'user', 'proceduresPerformed.procedure', 'prescriptions']);
        return view('ophthalmology.show', compact('record'));
    }

    public function edit(OphthalmologyRecord $record)
    {
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        $record->load(['proceduresPerformed', 'prescriptions']);
        return view('ophthalmology.edit', compact('record', 'procedures'));
    }

    public function update(Request $request, OphthalmologyRecord $record)
    {
        $validated = $request->validate([
            'visit_date' => 'required|date',
            'chief_complaint' => 'nullable|string',
            'va_od' => 'nullable|string',
            'va_os' => 'nullable|string',
            'va_ou' => 'nullable|string',
            'refraction_od' => 'nullable|string',
            'refraction_os' => 'nullable|string',
            'iop_od' => 'nullable|numeric',
            'iop_os' => 'nullable|numeric',
            'slit_lamp_findings' => 'nullable|string',
            'fundus_examination' => 'nullable|string',
            'diagnosis' => 'nullable|string',
            'treatment_plan' => 'nullable|string',
            'medications' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
        ]);

        $record->update($validated);

        return redirect()->route('ophthalmology.show', $record->id)
            ->with('success', 'Ophthalmology record updated successfully.');
    }

    public function destroy(OphthalmologyRecord $record)
    {
        $record->delete();
        return redirect()->route('ophthalmology.index')
            ->with('success', 'Ophthalmology record deleted successfully.');
    }
}
