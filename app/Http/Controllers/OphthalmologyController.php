<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\CheckIn;
use App\Models\OphthalmologyRecord;
use App\Models\OphthalmologyProcedure;
use App\Models\OphthalmologyPrescription;
use App\Models\OptometryRequest;
use App\Models\Patient;
use App\Models\Specialty;
use App\Services\Billing\BillingService;
use App\Services\ChartingService;
use Illuminate\Http\Request;

class OphthalmologyController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('read-ophthalmology'), 403);
        $records = OphthalmologyRecord::with(['patient', 'user'])->latest()->paginate(20);
        return view('ophthalmology.index', compact('records'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('create-ophthalmology'), 403);
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        $patient = $request->filled('patient_id') ? Patient::find($request->patient_id) : null;
        return view('ophthalmology.create', compact('procedures', 'patient'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('create-ophthalmology'), 403);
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
            'optometry_request_id' => 'nullable|exists:optometry_requests,id',
        ]);

        $data = collect($validated)->except('refraction', 'procedures', 'prescriptions', 'optometry_request_id')->all();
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

        // Close out the optometry request this exam was taken against, if any
        if (! empty($validated['optometry_request_id'])) {
            OptometryRequest::whereKey($validated['optometry_request_id'])
                ->where('status', OptometryRequest::STATUS_PENDING)
                ->update([
                    'status' => OptometryRequest::STATUS_COMPLETED,
                    'ophthalmology_record_id' => $record->id,
                ]);
        }

        return redirect()->route('app.patients.show', $validated['patient_id'])
            ->with('success', 'Ophthalmology record created successfully.');
    }

    public function show(OphthalmologyRecord $ophthalmology)
    {
        abort_unless(auth()->user()->can('read-ophthalmology'), 403);
        $ophthalmology->load(['patient', 'user', 'proceduresPerformed.procedure', 'prescriptions']);
        return view('ophthalmology.show', compact('ophthalmology'));
    }

    public function edit(OphthalmologyRecord $ophthalmology)
    {
        abort_unless(auth()->user()->can('update-ophthalmology'), 403);
        $procedures = OphthalmologyProcedure::where('is_active', true)->get();
        $ophthalmology->load(['proceduresPerformed', 'prescriptions']);
        return view('ophthalmology.edit', compact('ophthalmology', 'procedures'));
    }

    public function update(Request $request, OphthalmologyRecord $ophthalmology)
    {
        abort_unless(auth()->user()->can('update-ophthalmology'), 403);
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
        abort_unless(auth()->user()->can('delete-ophthalmology'), 403);
        $ophthalmology->delete();
        return redirect()->route('app.ophthalmology.index')
            ->with('success', 'Ophthalmology record deleted successfully.');
    }

    /**
     * Optical exam requests live on the patient profile's Ophthalmology tab;
     * this route just deep-links there.
     */
    public function optometryExam(Patient $patient)
    {
        abort_unless(auth()->user()->can('request-optometry'), 403);

        return redirect(route('app.patients.show', $patient) . '#ophthalmology');
    }

    /**
     * Raise a new optical exam request for the patient.
     */
    public function storeOptometryRequest(Patient $patient)
    {
        abort_unless(auth()->user()->can('request-optometry'), 403);

        $request = OptometryRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => session('active_branch_id') ?: $patient->branch_id,
            'requested_by' => auth()->id(),
            'status' => OptometryRequest::STATUS_PENDING,
        ]);

        // Raise the exam fee up front so Take Exam can be locked until it's paid
        $request->update(['billing_id' => $this->ensureOptometryCharge($patient)->id]);

        return redirect(route('app.patients.show', $patient) . '#ophthalmology')
            ->with('success', 'Optical exam request sent.');
    }

    /**
     * Take a requested optical exam: the optometry charge must be settled
     * first — unpaid requests are sent back to the profile.
     */
    public function takeOptometryExam(OptometryRequest $optometryRequest)
    {
        abort_unless(auth()->user()->can('create-ophthalmology'), 403);
        abort_unless($optometryRequest->isPending(), 404);

        $patient = $optometryRequest->patient;

        // Prefer the request's own charge — the patient may have other open
        // optometry billings that shouldn't gate this exam.
        $open = $optometryRequest->billing_id
            ? $optometryRequest->billing
            : $this->ensureOptometryCharge($patient);
        $optometryRequest->update(['billing_id' => $open->id]);

        if (! $open->isSettled()) {
            return redirect(route('app.patients.show', $patient) . '#ophthalmology')
                ->with('error', 'Payment is required before the optical exam can be taken.');
        }

        $procedures = OphthalmologyProcedure::where('is_active', true)->get();

        return view('ophthalmology.create', [
            'procedures' => $procedures,
            'patient' => $patient,
            'optometryRequest' => $optometryRequest,
        ]);
    }

    /**
     * Cancel a pending optical exam request, voiding its unpaid charge if any.
     */
    public function cancelOptometryRequest(OptometryRequest $optometryRequest)
    {
        abort_unless(auth()->user()->can('request-optometry'), 403);

        if (! $optometryRequest->isPending()) {
            return redirect()->back()->with('error', 'Only pending requests can be cancelled.');
        }

        // Resolve the charge: the request's own, or the patient's open
        // optometry billing for requests created before billing_id was stored.
        $billing = $optometryRequest->billing_id
            ? $optometryRequest->billing
            : Billing::where('user_id', $optometryRequest->patient_id)
                ->where('service', 'like', 'optometry:%')
                ->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID])
                ->latest()
                ->first();

        // Only void the fee when no other pending request still needs it —
        // requests for the same patient share a single open optometry charge.
        $sharedWithPending = OptometryRequest::where('patient_id', $optometryRequest->patient_id)
            ->where('status', OptometryRequest::STATUS_PENDING)
            ->whereKeyNot($optometryRequest->id)
            ->exists();

        if ($billing && ! $sharedWithPending
            && ! in_array($billing->status, [Billing::STATUS_PAID, Billing::STATUS_VOID], true)) {
            $billing->update([
                'status' => Billing::STATUS_VOID,
                'cancelled_reason' => 'Optical exam request cancelled',
                'cancelled_by' => auth()->id(),
            ]);
        }

        $optometryRequest->update(['status' => OptometryRequest::STATUS_CANCELLED]);

        return redirect(route('app.patients.show', $optometryRequest->patient_id) . '#ophthalmology')
            ->with('success', 'Optical exam request cancelled.');
    }

    /**
     * Raise (or reuse) the patient's open optometry charge.
     */
    private function ensureOptometryCharge(Patient $patient): Billing
    {
        $open = Billing::where('user_id', $patient->id)
            ->where('service', 'like', 'optometry:%')
            ->whereNotIn('status', [Billing::STATUS_PAID, Billing::STATUS_VOID])
            ->latest()
            ->first();

        if ($open) {
            return $open;
        }

        $specialty = Specialty::where('name', 'Optometry')->first()
            ?? Specialty::create([
                'name'            => 'Optometry',
                'price'           => 5000,
                'follow_up_price' => 0,
            ]);

        return app(BillingService::class)->createCharge(
            $specialty,
            'optometry',
            'OPTEXAM-' . $patient->id . '-' . now()->timestamp,
            $patient,
            1
        );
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
