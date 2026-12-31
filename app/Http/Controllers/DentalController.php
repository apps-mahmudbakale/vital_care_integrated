<?php

namespace App\Http\Controllers;

use App\Models\DentalProcedure;
use App\Models\DentalRecord;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DentalController extends Controller
{
    public function index()
    {
        return view('dental.index');
    }

    public function create()
    {
        $procedures = DentalProcedure::where('is_active', true)->get();
        return view('dental.create', compact('procedures'));
    }

    public function store(Request $request, BillingService $billingService)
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
            'tooth_findings' => 'nullable',
            'procedures' => 'nullable|array',
            'procedures.*' => 'exists:dental_procedures,id',
            'procedure_teeth' => 'nullable|array',
            'prescriptions' => 'nullable|array',
        ]);

        if (isset($validated['tooth_findings']) && is_string($validated['tooth_findings'])) {
            $validated['tooth_findings'] = json_decode($validated['tooth_findings'], true);
        }

        $record = DentalRecord::create([
            'patient_id' => $validated['patient_id'],
            'branch_id' => session('active_branch_id'),
            'user_id' => auth()->id(),
            ...$validated,
        ]);

        $teeth = $request->input('procedure_teeth', []);

        // Add procedures
        if ($request->has('procedures')) {
            foreach ($request->procedures as $procedureId) {
                $performed = $record->proceduresPerformed()->create([
                    'procedure_id' => $procedureId,
                    'tooth_number' => $teeth[$procedureId] ?? null,
                ]);

                $this->billProcedure($billingService, $performed, $record);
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
        $record->load(['patient.user', 'user', 'proceduresPerformed.procedure', 'prescriptions']);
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
            'tooth_findings' => 'nullable',
            'diagnosis' => 'nullable|string',
            'treatment_plan' => 'nullable|string',
            'radiographs' => 'nullable|string',
            'medications' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'procedures' => 'nullable|array',
            'procedures.*' => 'exists:dental_procedures,id',
            'procedure_teeth' => 'nullable|array',
        ]);

        if (isset($validated['tooth_findings']) && is_string($validated['tooth_findings'])) {
            $validated['tooth_findings'] = json_decode($validated['tooth_findings'], true);
        }

        $record->update($validated);

        // Sync performed procedures (charges are only created on initial store)
        $record->proceduresPerformed()->delete();
        $teeth = $request->input('procedure_teeth', []);
        if ($request->has('procedures')) {
            foreach ($request->procedures as $procedureId) {
                $record->proceduresPerformed()->create([
                    'procedure_id' => $procedureId,
                    'tooth_number' => $teeth[$procedureId] ?? null,
                ]);
            }
        }

        return redirect()->route('app.dental.show', $record->id)
            ->with('success', 'Dental record updated successfully.');
    }

    public function destroy(DentalRecord $record)
    {
        $record->delete();
        return redirect()->route('app.dental.index')
            ->with('success', 'Dental record deleted successfully.');
    }

    private function billProcedure(BillingService $billingService, $performed, DentalRecord $record): void
    {
        $procedure = $performed->procedure;
        if (! $procedure) {
            return;
        }

        try {
            $billingService->createCharge(
                $procedure,
                'dental',
                'DENT-' . $record->id . '-' . $performed->id,
                $record->patient,
                1,
                ['label' => $procedure->name]
            );
        } catch (\Throwable $e) {
            Log::warning('Dental procedure billing failed', [
                'dental_record_id' => $record->id,
                'procedure_id' => $procedure->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
