<?php

namespace App\Http\Controllers;

use App\Models\OnlineConsultation;
use App\Models\User;
use App\Notifications\ConsultationNotification;
use App\Services\VideoSDKService;
use Illuminate\Http\Request;

class OnlineConsultationController extends Controller
{
    public function index()
    {
        $consultations = OnlineConsultation::with(['patient.user', 'specialty', 'doctor'])
            ->latest()->paginate(20);
        return view('consultations.index', compact('consultations'));
    }

    public function create()
    {
        $patients = \App\Models\Patient::with('user')->orderBy('id')->get();
        $doctors = User::whereDoesntHave('roles', fn($q) => $q->where('name', 'patient'))->get();
        $specialties = \App\Models\Specialty::orderBy('name')->get();

        return view('consultations.create', compact('patients', 'doctors', 'specialties'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id'        => 'required|exists:patients,id',
            'doctor_id'         => 'nullable|exists:users,id',
            'specialty_id'      => 'nullable|exists:specialties,id',
            'consultation_type' => 'required|in:instant,scheduled',
            'scheduled_at'      => 'required_if:consultation_type,scheduled|nullable|date|after:now',
            'subject'           => 'required|string|max:255',
            'description'       => 'required|string',
        ]);

        $validated['status'] = 'pending';

        $consultation = OnlineConsultation::create($validated);

        $this->notifyPatient($consultation, ConsultationNotification::REQUESTED);
        $this->notifyDoctor($consultation, ConsultationNotification::REQUESTED);

        return redirect()->route('app.online-consultations.index')
            ->with('success', 'Consultation request created.');
    }

    public function show($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        $consultation->load(['patient.user', 'specialty', 'doctor']);
        return view('consultations.show', compact('consultation'));
    }

    public function accept($id, VideoSDKService $sdk)
    {
        $consultation = OnlineConsultation::findOrFail($id);

        $meetingId = $sdk->createMeeting();

        if (!$meetingId) {
            return redirect("/app/online-consultations/{$id}")
                ->with('error', 'Could not create video meeting. Please check your VideoSDK API credentials in .env.');
        }

        $token = $sdk->generateToken();

        $consultation->update([
            'status'        => 'accepted',
            'assigned_to'   => auth()->id(),
            'meeting_id'    => $meetingId,
            'meeting_token' => $token,
        ]);

        // Notify patient: consultation accepted
        $this->notifyPatient($consultation, ConsultationNotification::ACCEPTED);

        return redirect("/app/online-consultations/{$id}")
            ->with('success', 'Consultation accepted. Meeting room is ready.');
    }

    public function decline($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        $consultation->update(['status' => 'cancelled']);

        // Notify patient: declined
        $this->notifyPatient($consultation, ConsultationNotification::DECLINED);

        return redirect("/app/online-consultations/{$id}")->with('success', 'Consultation declined.');
    }

    public function precall($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        abort_if(!$consultation->meeting_id, 403, 'No meeting room assigned.');

        return view('precall', [
            'consultation'    => $consultation,
            'participantName' => auth()->user()->firstname . ' ' . auth()->user()->lastname,
            'role'            => 'doctor',
            'joinUrl'         => route('app.online-consultations.room.join', $id),
            'backUrl'         => route('app.online-consultations.show', $id),
        ]);
    }

    public function startRoom($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        abort_if(!$consultation->meeting_id, 403, 'No meeting room assigned.');

        $consultation->update(['status' => 'in_progress']);

        // Notify patient: room is live, join now
        $this->notifyPatient($consultation, ConsultationNotification::STARTED);

        return redirect()->route('app.online-consultations.precall', $id);
    }

    public function joinRoom($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        abort_if(!$consultation->meeting_id, 403, 'No meeting room assigned.');

        return view('consultations.room', [
            'consultation'    => $consultation,
            'participantName' => auth()->user()->firstname . ' ' . auth()->user()->lastname,
            'role'            => 'doctor',
        ]);
    }

    public function update(Request $request, $id)
    {
        $consultation = OnlineConsultation::findOrFail($id);

        $validated = $request->validate([
            'status'       => 'required|in:pending,accepted,in_progress,completed,cancelled',
            'doctor_notes' => 'nullable|string',
            'assigned_to'  => 'nullable|exists:users,id',
        ]);

        $wasCompleted = $consultation->status !== 'completed' && $validated['status'] === 'completed';

        $consultation->update($validated);

        if ($wasCompleted) {
            $this->notifyPatient($consultation, ConsultationNotification::COMPLETED);
        }

        return redirect("/app/online-consultations/{$id}")->with('success', 'Consultation updated.');
    }

    /**
     * Mark consultation as completed (called from room when doctor ends the call).
     */
    public function complete($id)
    {
        $consultation = OnlineConsultation::findOrFail($id);

        // Only mark complete if it was actually in progress
        if ($consultation->status === 'in_progress') {
            $consultation->update([
                'status'           => 'completed',
                'ended_at'         => now(),
                'recording_status' => $consultation->recording_status === 'recording' ? 'stopped' : $consultation->recording_status,
            ]);

            $this->notifyPatient($consultation, ConsultationNotification::COMPLETED);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Start cloud recording via VideoSDK API.
     */
    public function startRecording($id, VideoSDKService $sdk)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        abort_if(!$consultation->meeting_id, 403, 'No meeting room.');

        $result = $sdk->startRecording($consultation->meeting_id);

        if (!$result) {
            return response()->json(['error' => 'Failed to start recording.'], 500);
        }

        $consultation->update(['recording_status' => 'recording']);

        return response()->json(['success' => true, 'message' => 'Recording started.']);
    }

    /**
     * Stop cloud recording via VideoSDK API.
     */
    public function stopRecording($id, VideoSDKService $sdk)
    {
        $consultation = OnlineConsultation::findOrFail($id);
        abort_if(!$consultation->meeting_id, 403, 'No meeting room.');

        $result = $sdk->stopRecording($consultation->meeting_id);

        $consultation->update(['recording_status' => 'stopped']);

        return response()->json(['success' => true, 'message' => 'Recording stopped.']);
    }

    /**
     * VideoSDK webhook — receives recording status callbacks.
     *
     * Payload shape (from VideoSDK docs):
     * {
     *   "webhookType": "recording-stopped",
     *   "data": {
     *     "meetingId": "...",
     *     "sessionId": "...",
     *     "fileUrl":   "https://cdn.videosdk.live/...",
     *     "filePath":  "/encoded/videos/..."
     *   }
     * }
     */
    public function recordingWebhook(Request $request)
    {
        $webhookType = $request->input('webhookType');
        $data        = $request->input('data', []);
        $meetingId   = $data['meetingId'] ?? null;

        \Log::info('VideoSDK webhook received', ['type' => $webhookType, 'meetingId' => $meetingId]);

        switch ($webhookType) {
            case 'recording-started':
                if ($meetingId) {
                    OnlineConsultation::where('meeting_id', $meetingId)
                        ->update(['recording_status' => 'recording']);
                }
                break;

            case 'recording-stopped':
                $fileUrl = $data['fileUrl'] ?? null;
                if ($meetingId) {
                    OnlineConsultation::where('meeting_id', $meetingId)
                        ->update([
                            'recording_status' => $fileUrl ? 'ready' : 'stopped',
                            'recording_url'    => $fileUrl,
                        ]);
                }
                break;

            case 'recording-failed':
                if ($meetingId) {
                    OnlineConsultation::where('meeting_id', $meetingId)
                        ->update(['recording_status' => 'failed']);
                }
                break;
        }

        return response()->json(['ok' => true]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function notifyPatient(OnlineConsultation $consultation, string $event): void
    {
        try {
            $patientUser = $consultation->patient?->user;
            if ($patientUser) {
                $patientUser->notify(new ConsultationNotification($consultation, $event));
            }
        } catch (\Throwable $e) {
            \Log::warning('ConsultationNotification (patient) failed: ' . $e->getMessage());
        }
    }

    private function notifyDoctor(OnlineConsultation $consultation, string $event): void
    {
        try {
            $doctor = $consultation->doctor;
            if ($doctor) {
                $doctor->notify(new ConsultationNotification($consultation, $event));
            }
        } catch (\Throwable $e) {
            \Log::warning('ConsultationNotification (doctor) failed: ' . $e->getMessage());
        }
    }
}
