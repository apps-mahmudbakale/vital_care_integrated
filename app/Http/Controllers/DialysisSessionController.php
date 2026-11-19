<?php

namespace App\Http\Controllers;

use App\Models\Billing;
use App\Models\DialysisConsent;
use App\Models\DialysisSession;
use App\Services\DialysisSessionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DialysisSessionController extends Controller
{
    public function __construct(private DialysisSessionService $sessions) {}

    public function index()
    {
        $this->authorize('read-dialysis');

        return view('dialysis.index');
    }

    public function maintenance()
    {
        $this->authorize('read-dialysis');

        return view('dialysis.maintenance');
    }

    public function show(DialysisSession $dialysisSession)
    {
        $this->authorize('read-dialysis');

        $dialysisSession->load(['patient.user', 'dialysis', 'user', 'station', 'machine', 'bills']);
        $patient = $dialysisSession->patient;
        abort_unless($patient, 404, 'The patient for this session is no longer available.');

        $wallet_balance = $patient->wallet ? $patient->wallet->balance : 0;

        $outstanding_balance = Billing::where('bill_ref', $dialysisSession->bill_ref)
            ->unsettled()
            ->sum('amount');

        return view('dialysis.show', compact(
            'dialysisSession',
            'patient',
            'wallet_balance',
            'outstanding_balance'
        ));
    }

    public function printConsent(DialysisSession $dialysisSession, DialysisConsent $consent)
    {
        $this->authorize('read-dialysis');

        // Route-model binding resolves the consent independently, so scope it
        // to this session to prevent printing another session's record.
        abort_unless((int) $consent->dialysis_session_id === (int) $dialysisSession->id, 404);

        $dialysisSession->load(['patient.user', 'dialysis', 'user']);

        return view('dialysis.consent-print', [
            'consent' => $consent,
            'dialysisSession' => $dialysisSession,
            'settings' => app(\App\Settings\SystemSettings::class),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create-dialysis');

        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'dialysis_id' => ['required', 'exists:dialysis,id'],
            'scheduled_at' => ['required', 'date'],
            'schedule' => ['nullable', 'in:' . implode(',', array_keys(DialysisSession::SCHEDULES))],
            'diabetic' => ['nullable', 'boolean'],
            'nephrologist_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'presenting_complaint' => ['nullable', 'string'],
            'treatment_plan' => ['nullable', 'string'],
        ]);

        $session = $this->sessions->schedule($data);

        return redirect()->route('app.dialysis.show', $session)
            ->with('success', 'Dialysis session scheduled.');
    }

    public function start(DialysisSession $dialysisSession)
    {
        $this->authorize('update-dialysis');

        try {
            $this->sessions->start($dialysisSession);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Dialysis session started.');
    }

    public function complete(Request $request, DialysisSession $dialysisSession)
    {
        $this->authorize('update-dialysis');

        $data = $request->validate([
            'outcome' => ['required', 'in:' . implode(',', array_keys(DialysisSession::OUTCOMES))],
        ]);

        try {
            $this->sessions->complete($dialysisSession, $data['outcome']);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Dialysis session completed.');
    }

    public function cancel(DialysisSession $dialysisSession)
    {
        $this->authorize('update-dialysis');

        try {
            $this->sessions->cancel($dialysisSession);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Dialysis session cancelled.');
    }

    public function scheduleRoom(Request $request, DialysisSession $dialysisSession)
    {
        $this->authorize('update-dialysis');

        $data = $request->validate([
            'station_id' => ['required', 'exists:dialysis_stations,id'],
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'machine_id' => ['nullable', 'exists:dialysis_machines,id'],
        ]);

        try {
            $this->sessions->setRoom($dialysisSession, $data);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Room and schedule updated.');
    }

    public function destroy(DialysisSession $dialysisSession)
    {
        $this->authorize('delete-dialysis');

        try {
            $this->sessions->cancel($dialysisSession);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('app.dialysis.index')
            ->with('success', 'Dialysis session removed from the schedule.');
    }
}
