<?php

namespace App\Http\Controllers;

use App\Models\OnlineConsultation;
use App\Models\Specialty;
use App\Notifications\ConsultationNotification;
use Illuminate\Http\Request;

class PatientPortalController extends Controller
{
    private function getPatient()
    {
        $patient = auth()->user()->patient;
        abort_if(!$patient, 403, 'No patient profile linked to your account.');
        return $patient;
    }

    public function dashboard()
    {
        $patient = $this->getPatient();
        $upcomingAppointments = $patient->appointments()->where('status', 'Scheduled')
            ->where('start_at', '>=', now())->orderBy('start_at')->take(3)->get();
        $pendingBills = $patient->billings()->where('status', 0)->sum('amount');
        $labRequests = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->with('test')->latest()->take(5)->get();
        $consultations = OnlineConsultation::where('patient_id', $patient->id)->latest()->take(3)->get();

        return view('patient-portal.dashboard', compact(
            'patient', 'upcomingAppointments', 'pendingBills', 'labRequests', 'consultations'
        ));
    }

    public function appointments()
    {
        $patient = $this->getPatient();
        $appointments = $patient->appointments()->with(['appointmentType', 'specialty'])
            ->orderByDesc('start_at')->paginate(15);
        return view('patient-portal.appointments', compact('patient', 'appointments'));
    }

    public function labResults()
    {
        $patient = $this->getPatient();
        $labRequests = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->with(['test', 'result'])->latest()->paginate(15);
        return view('patient-portal.lab-results', compact('patient', 'labRequests'));
    }

    public function radiology()
    {
        $patient = $this->getPatient();
        $radiologyRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->with(['test', 'result'])->latest()->paginate(15);
        return view('patient-portal.radiology', compact('patient', 'radiologyRequests'));
    }

    public function billing()
    {
        $patient = $this->getPatient();
        $billings = $patient->billings()->latest()->paginate(15);
        return view('patient-portal.billing', compact('patient', 'billings'));
    }

    public function consultations()
    {
        $patient = $this->getPatient();
        $consultations = OnlineConsultation::where('patient_id', $patient->id)->latest()->paginate(15);
        return view('patient-portal.consultations.index', compact('patient', 'consultations'));
    }

    public function createConsultation()
    {
        $patient = $this->getPatient();
        $specialties = Specialty::all();
        $doctors = \App\Models\User::whereDoesntHave('roles', fn($q) => $q->where('name', 'patient'))->get();
        return view('patient-portal.consultations.create', compact('patient', 'specialties', 'doctors'));
    }

    public function storeConsultation(Request $request)
    {
        $patient = $this->getPatient();

        $validated = $request->validate([
            'doctor_id'         => 'required|exists:users,id',
            'specialty_id'      => 'nullable|exists:specialties,id',
            'consultation_type' => 'required|in:instant,scheduled',
            'scheduled_at'      => 'required_if:consultation_type,scheduled|nullable|date|after:now',
            'subject'           => 'required|string|max:255',
            'description'       => 'required|string',
        ]);

        $validated['patient_id'] = $patient->id;
        $validated['status'] = 'pending';

        OnlineConsultation::create($validated);

        // Notify the chosen doctor about the new request
        try {
            $doctor = \App\Models\User::find($validated['doctor_id']);
            if ($doctor) {
                $consultation = OnlineConsultation::where('patient_id', $patient->id)
                    ->latest()->first();
                $doctor->notify(new ConsultationNotification($consultation, ConsultationNotification::REQUESTED));
            }
        } catch (\Throwable $e) {
            \Log::warning('ConsultationNotification (doctor) failed: ' . $e->getMessage());
        }

        return redirect()->route('patient.consultations')
            ->with('success', 'Consultation request submitted. Waiting for doctor to accept.');
    }

    public function joinConsultation($id)
    {
        $patient = $this->getPatient();
        $consultation = OnlineConsultation::where('patient_id', $patient->id)->findOrFail($id);

        abort_if(!$consultation->meeting_id, 403, 'Meeting not started yet.');
        abort_if(!in_array($consultation->status, ['accepted', 'in_progress']), 403, 'Consultation is not active yet.');

        return view('patient-portal.consultations.room', [
            'consultation'    => $consultation,
            'participantName' => auth()->user()->firstname . ' ' . auth()->user()->lastname,
            'role'            => 'patient',
        ]);
    }

    public function precall($id)
    {
        $patient = $this->getPatient();
        $consultation = OnlineConsultation::where('patient_id', $patient->id)->findOrFail($id);

        abort_if(!$consultation->meeting_id, 403, 'Meeting not ready yet. Wait for the doctor to accept.');
        abort_if(!in_array($consultation->status, ['accepted', 'in_progress']), 403, 'Consultation is not active yet.');

        return view('precall', [
            'consultation'    => $consultation,
            'participantName' => auth()->user()->firstname . ' ' . auth()->user()->lastname,
            'role'            => 'patient',
            'joinUrl'         => route('patient.consultations.join', $id),
            'backUrl'         => route('patient.consultations'),
        ]);
    }

    public function showConsultation($id)
    {
        $patient = $this->getPatient();
        $consultation = OnlineConsultation::where('patient_id', $patient->id)
            ->with(['doctor', 'specialty'])
            ->findOrFail($id);

        return view('patient-portal.consultations.show', compact('consultation'));
    }

    public function printLabResult($id, \App\Settings\SystemSettings $settings)
    {
        $patient = $this->getPatient();
        $labRequest = \App\Models\LabRequest::where('patient_id', $patient->id)
            ->with(['patient.user', 'test.template', 'user'])
            ->findOrFail($id);

        $result = \App\Models\LabResult::where('lab_request_id', $labRequest->id)
            ->with(['items.templateItem.parameter', 'approvedBy', 'user'])
            ->first();

        abort_if(!$result || !$result->is_approved, 403, 'Result not available yet.');

        return view('patient-portal.lab-result-print', compact('labRequest', 'result', 'settings'));
    }

    public function printRadiologyResult($id, \App\Settings\SystemSettings $settings)
    {
        $patient = $this->getPatient();
        $radiologyRequest = \App\Models\RadiologyRequest::where('patient_id', $patient->id)
            ->with(['patient.user', 'test', 'user'])
            ->findOrFail($id);

        $result = \App\Models\RadiologyResult::where('radiology_request_id', $radiologyRequest->id)
            ->with(['approvedBy', 'user'])
            ->first();

        abort_if(!$result || !$result->is_approved, 403, 'Result not available yet.');

        return view('patient-portal.radiology-result-print', compact('radiologyRequest', 'result', 'settings'));
    }
}
