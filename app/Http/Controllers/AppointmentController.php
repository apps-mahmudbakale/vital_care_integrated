<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index()
    {
        return view('appointments.index');
    }

    public function create($patientId = null)
    {
        $selectedPatient = $patientId
            ? Patient::with('user')->findOrFail($patientId)
            : null;

        return view('appointments.create', [
            'appointmentTypes'  => AppointmentType::all(),
            'clinics'           => Clinic::all(),
            'specialties'       => Specialty::all(),
            'patients'          => Patient::with('user')->get(),
            'selectedPatientId' => $selectedPatient?->id,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'          => 'required|exists:patients,id',
            'appointment_type_id' => 'required|exists:appointment_types,id',
            'clinic_id'           => 'required|exists:clinics,id',
            'specialty_id'        => 'required|exists:specialties,id',
            'start_at'            => 'required|date',
            'end_at'              => 'required|date',
            'is_all_day'          => 'boolean',
            'is_follow_up'        => 'boolean',
            'notes'               => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['status']     = 'Scheduled';

        $appointment = Appointment::create($validated);

        if ($request->ajax()) {
            return response()->json([
                'message'          => 'Appointment scheduled successfully.',
                // The global modal handler looks for this key to show the toast.
                'notify'           => [
                    'type'    => 'success',
                    'message' => 'Appointment scheduled successfully.',
                ],
                'check_in_prompt'  => Carbon::parse($appointment->start_at)->isToday(),
                'appointment_id'   => $appointment->id,
                'patient_name'     => $appointment->patient->user->firstname,
            ]);
        }

        return redirect()->route('app.appointments.index')->with('success', 'Appointment scheduled successfully.');
    }

    public function events()
    {
        $appointments = Appointment::with(['patient.user', 'appointmentType', 'clinic', 'specialty', 'creator'])
            ->when(auth()->user()->hasRole('patient'), function ($query) {
                $query->whereHas('patient', fn($q) => $q->where('user_id', auth()->id()));
            })
            ->get();

        $events = $appointments->map(function ($appointment) {
            $specialty    = $appointment->specialty;
            $isFollowUp   = $appointment->is_follow_up;
            $consultPrice = $isFollowUp
                ? ($specialty?->follow_up_price ?? 0)
                : ($specialty?->price ?? 0);

            $creator     = $appointment->creator;
            $creatorName = $creator
                ? trim(($creator->firstname ?? '') . ' ' . ($creator->lastname ?? ''))
                : 'System';

            return [
                'id'    => $appointment->id,
                'title' => $appointment->patient->user->firstname . ' ' . $appointment->patient->user->lastname
                         . ' (' . $appointment->appointmentType->name . ')',
                'start'  => $appointment->start_at->toIso8601String(),
                'end'    => $appointment->end_at->toIso8601String(),
                'allDay' => $appointment->is_all_day,
                'extendedProps' => [
                    'status'           => $appointment->status,
                    'hospital_no'      => $appointment->patient->hospital_no,
                    'patient_name'     => $appointment->patient->user->firstname . ' ' . $appointment->patient->user->lastname,
                    'appointment_type' => $appointment->appointmentType->name,
                    'clinic'           => $appointment->clinic?->name ?? '—',
                    'specialty'        => $appointment->specialty?->name ?? '—',
                    'notes'            => $appointment->notes ?? '',
                    'is_follow_up'     => $appointment->is_follow_up,
                    'is_all_day'       => $appointment->is_all_day,
                    'start_formatted'  => $appointment->start_at->format('M j, Y  h:i A'),
                    'end_formatted'    => $appointment->end_at->format('M j, Y  h:i A'),
                    'creator_name'     => $creatorName,
                    'created_by_id'    => $appointment->created_by,
                    'consult_price'    => $consultPrice,
                    'has_checkin'      => $appointment->checkIn()->exists(),
                ],
                'backgroundColor' => $this->statusColor($appointment->status),
                'borderColor'     => $this->statusColor($appointment->status),
                'textColor'       => '#ffffff',
            ];
        });

        return response()->json($events);
    }

    private function statusColor(string $status): string
    {
        return match ($status) {
            'Scheduled'   => '#7367f0',
            'Checked-in'  => '#00bad1',
            'In Progress' => '#ff9f43',
            'Completed'   => '#28c76f',
            'Cancelled'   => '#ea5455',
            default       => '#a8aaae',
        };
    }

    public function edit(Appointment $appointment)
    {
        // Only the creator may edit
        abort_unless($appointment->created_by === auth()->id(), 403, 'You are not authorised to edit this appointment.');

        return view('appointments.edit', [
            'appointment'      => $appointment,
            'appointmentTypes' => AppointmentType::all(),
            'clinics'          => Clinic::all(),
            'specialties'      => Specialty::all(),
            'patients'         => Patient::with('user')->get(),
        ]);
    }

    public function update(Request $request, Appointment $appointment)
    {
        // Only the creator may update
        abort_unless($appointment->created_by === auth()->id(), 403, 'You are not authorised to edit this appointment.');

        $validated = $request->validate([
            'patient_id'          => 'required|exists:patients,id',
            'appointment_type_id' => 'required|exists:appointment_types,id',
            'clinic_id'           => 'required|exists:clinics,id',
            'specialty_id'        => 'required|exists:specialties,id',
            'start_at'            => 'required|date',
            'end_at'              => 'required|date',
            'is_all_day'          => 'boolean',
            'is_follow_up'        => 'boolean',
            'notes'               => 'nullable|string',
        ]);

        $appointment->update($validated);

        if ($request->ajax()) {
            return response()->json([
                'message' => 'Appointment updated successfully.',
                'notify'  => [
                    'type'    => 'success',
                    'message' => 'Appointment updated successfully.',
                ],
            ]);
        }

        return redirect()->route('app.appointments.index')->with('success', 'Appointment updated successfully.');
    }
}
