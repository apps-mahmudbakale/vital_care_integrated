<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\CheckIn;
use App\Models\OphthalmologyRecord;
use App\Models\OphthalmologyProcedure;
use App\Models\OphthalmologyPrescription;
use App\Models\Patient;
use App\Models\Specialty;
use App\Services\Billing\BillingService;
use App\Services\ChartingService;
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

    /**
     * Standalone optical/optometry examination. Raises (or reuses) an unpaid
     * 'optometry' charge for the patient and only opens the exam form once
     * that charge is settled — the exam runs solo, no charting required.
     */
    public function optometryExam(Patient $patient)
    {
        abort_unless(auth()->user()->can('create-ophthalmology'), 403);

        $open = Billing::where('user_id', $patient->id)
            ->where('service', 'like', 'optometry:%')
            ->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID])
            ->latest()
            ->first();

        if (! $open) {
            $specialty = Specialty::where('name', 'Optometry')->first()
                ?? Specialty::create([
                    'name'            => 'Optometry',
                    'price'           => 5000,
                    'follow_up_price' => 0,
                ]);

            $open = app(BillingService::class)->createCharge(
                $specialty,
                'optometry',
                'OPTEXAM-' . $patient->id . '-' . now()->timestamp,
                $patient,
                1
            );
        }

        if (! $open->isSettled()) {
            return view('ophthalmology.payment-required', [
                'patient' => $patient,
                'billing' => $open,
            ]);
        }

        $procedures = OphthalmologyProcedure::where('is_active', true)->get();

        return view('ophthalmology.create', compact('procedures', 'patient'));
    }

    /**
     * Save only the ophthalmic examination for an open visit — the charting
     * flow stays untouched so the doctor can conclude it separately.
     */
    public function storeForCheckIn(Request $request, CheckIn $checkIn)
    {
        abort_unless(auth()->user()->can('create-ophthalmology'), 403);

        app(ChartingService::class)->saveOphthalmology($checkIn, $request->all(), auth()->id());

        return response()->json(['success' => true]);
    }
}
