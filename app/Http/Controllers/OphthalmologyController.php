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

    public function create(Request $request)
    {
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        $patient = $request->filled('patient_id') ? Patient::find($request->patient_id) : null;
        return view('ophthalmology.create', compact('procedures', 'patient'));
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
            'va_pinhole_od' => 'nullable|string',
            'va_pinhole_os' => 'nullable|string',
            'va_glasses_od' => 'nullable|string',
            'va_glasses_os' => 'nullable|string',
            'va_disabilities' => 'nullable|string',
            'va_comment' => 'nullable|string',
            'refraction_od' => 'nullable|string',
            'refraction_os' => 'nullable|string',
            'refraction' => 'nullable|array',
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

        $data = collect($validated)->except('refraction', 'procedures', 'prescriptions')->all();
        $data['refraction_data'] = $validated['refraction'] ?? null;

        $record = OphthalmologyRecord::create([
            'patient_id' => $validated['patient_id'],
            'branch_id' => session('active_branch_id'),
            'user_id' => auth()->id(),
            ...$data,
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

    public function show(OphthalmologyRecord $ophthalmology)
    {
        $ophthalmology->load(['patient', 'user', 'proceduresPerformed.procedure', 'prescriptions']);
        return view('ophthalmology.show', compact('ophthalmology'));
    }

    public function edit(OphthalmologyRecord $ophthalmology)
    {
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        $ophthalmology->load(['proceduresPerformed', 'prescriptions']);
        return view('ophthalmology.edit', compact('ophthalmology', 'procedures'));
    }

    public function update(Request $request, OphthalmologyRecord $ophthalmology)
    {
        $validated = $request->validate([
            'visit_date' => 'required|date',
            'chief_complaint' => 'nullable|string',
            'va_od' => 'nullable|string',
            'va_os' => 'nullable|string',
            'va_ou' => 'nullable|string',
            'va_pinhole_od' => 'nullable|string',
            'va_pinhole_os' => 'nullable|string',
            'va_glasses_od' => 'nullable|string',
            'va_glasses_os' => 'nullable|string',
            'va_disabilities' => 'nullable|string',
            'va_comment' => 'nullable|string',
            'refraction_od' => 'nullable|string',
            'refraction_os' => 'nullable|string',
            'refraction' => 'nullable|array',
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

        $data = collect($validated)->except('refraction')->all();
        $data['refraction_data'] = $validated['refraction'] ?? null;

        $ophthalmology->update($data);

        return redirect()->route('app.ophthalmology.show', $ophthalmology->id)
            ->with('success', 'Ophthalmology record updated successfully.');
    }

    public function destroy(OphthalmologyRecord $ophthalmology)
    {
        $ophthalmology->delete();
        return redirect()->route('app.ophthalmology.index')
            ->with('success', 'Ophthalmology record deleted successfully.');
    }
}
