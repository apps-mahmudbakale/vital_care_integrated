<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index()
    {
        return view('appointments.index');
    }

    public function create()
    {
        return view('appointments.create', [
            'appointmentTypes' => \App\Models\AppointmentType::all(),
            'clinics' => \App\Models\Clinic::all(),
            'specialties' => \App\Models\Specialty::all(),
            'patients' => \App\Models\Patient::with('user')->get(), // Simple list for now
        ]);
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'appointment_type_id' => 'required|exists:appointment_types,id',
            'clinic_id' => 'required|exists:clinics,id',
            'specialty_id' => 'required|exists:specialties,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date',
            'is_all_day' => 'boolean',
            'is_follow_up' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['status'] = 'Scheduled';

        $appointment = \App\Models\Appointment::create($validated);

        

        \App\Models\Billing::create([
            'service'    => 'pharmacy:' . ($itemRequest->generic->name ?? $itemRequest->drug->name ?? 'Medication'),
            'service_id' => $itemRequest->drug_id ?: ($itemRequest->generic ? $itemRequest->generic->id : null),
            'user_id'    => $itemRequest->patient_id,
            'quantity'   => $qtyToDispense,
            'amount'     => $price * $qtyToDispense,
            'bill_ref'   => $itemRequest->bill_ref,
            'payer_id'   => $itemRequest->patient_id,
            'status'     => 0, // Unpaid
        ]);

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Appointment scheduled successfully.',
                'check_in_prompt' => \Carbon\Carbon::parse($appointment->start_at)->isToday(),
                'appointment_id' => $appointment->id,
                'patient_name' => $appointment->patient->user->firstname
            ]);
        }

        return redirect()->route('app.appointments.index')->with('success', 'Appointment scheduled successfully.');
    }

    public function show(\App\Models\Appointment $appointment)
    {
        $appointment->load(['patient.user', 'appointmentType', 'clinic', 'specialty']);
        return view('appointments.show', compact('appointment'));
    }

    public function edit(\App\Models\Appointment $appointment)
    {
        return view('appointments.edit', [
            'appointment' => $appointment,
            'appointmentTypes' => \App\Models\AppointmentType::all(),
            'clinics' => \App\Models\Clinic::all(),
            'specialties' => \App\Models\Specialty::all(),
            'patients' => \App\Models\Patient::with('user')->get(),
        ]);
    }

    public function update(Request $request, \App\Models\Appointment $appointment)
    {
        $validated = $request->validate([
            'appointment_type_id' => 'required|exists:appointment_types,id',
            'clinic_id' => 'required|exists:clinics,id',
            'specialty_id' => 'required|exists:specialties,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $validated['is_all_day'] = $request->has('is_all_day') ? 1 : 0;
        $validated['is_follow_up'] = $request->has('is_follow_up') ? 1 : 0;

        $appointment->update($validated);

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Appointment updated successfully.',
            ]);
        }

        return redirect()->route('app.appointments.index')->with('success', 'Appointment updated successfully.');
    }
}
