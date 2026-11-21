<?php

namespace App\Livewire\Dialysis;

use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\Patient;
use App\Services\DialysisSessionService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SessionList extends Component
{
    use WithPagination;

    public string $status = DialysisSession::STATUS_SCHEDULED;
    public $patientId = '';

    public $newPatientId = '';
    public $newDialysisId = '';
    public $newScheduledAt = '';
    public $newSchedule = DialysisSession::SCHEDULE_MORNING;
    public $newDiabetic = false;
    public $newNotes = '';
    public bool $showNewForm = false;

    protected $queryString = ['status', 'patientId'];

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function updatingPatientId()
    {
        $this->resetPage();
    }

    public function openNewForm(): void
    {
        $this->authorize('create-dialysis');
        $this->reset([
            'newPatientId', 'newDialysisId', 'newScheduledAt',
            'newSchedule', 'newDiabetic', 'newNotes',
        ]);
        $this->newSchedule = DialysisSession::SCHEDULE_MORNING;
        $this->showNewForm = true;
    }

    public function submitNewSession(): void
    {
        $this->authorize('create-dialysis');

        $this->validate([
            'newPatientId' => ['required', 'exists:patients,id'],
            'newDialysisId' => ['required', 'exists:dialysis,id'],
            'newScheduledAt' => ['required', 'date'],
            'newSchedule' => ['required', Rule::in(array_keys(DialysisSession::SCHEDULES))],
            'newDiabetic' => ['boolean'],
            'newNotes' => ['nullable', 'string'],
        ]);

        app(DialysisSessionService::class)->schedule([
            'patient_id' => $this->newPatientId,
            'dialysis_id' => $this->newDialysisId,
            'scheduled_at' => $this->newScheduledAt,
            'schedule' => $this->newSchedule,
            'diabetic' => $this->newDiabetic,
            'notes' => $this->newNotes,
        ]);

        $this->reset([
            'newPatientId', 'newDialysisId', 'newScheduledAt',
            'newSchedule', 'newDiabetic', 'newNotes', 'showNewForm',
        ]);
        $this->newSchedule = DialysisSession::SCHEDULE_MORNING;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Dialysis session scheduled.']);
    }

    public function startSession(int $id): void
    {
        $this->authorize('update-dialysis');
        $session = DialysisSession::findOrFail($id);

        try {
            app(DialysisSessionService::class)->start($session);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session started.']);
    }

    public function cancelSession(int $id): void
    {
        $this->authorize('update-dialysis');
        $session = DialysisSession::findOrFail($id);

        try {
            app(DialysisSessionService::class)->cancel($session);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session cancelled.']);
    }

    public function render()
    {
        $sessions = DialysisSession::with(['patient.user', 'dialysis', 'user', 'station'])
            ->where('status', $this->status)
            ->when($this->patientId, fn ($query) => $query->where('patient_id', $this->patientId))
            ->orderBy('scheduled_at', 'desc')
            ->paginate(15);

        return view('livewire.dialysis.session-list', [
            'sessions' => $sessions,
            'patients' => Patient::with('user')->orderBy('hospital_no')->get(),
            'dialysisList' => Dialysis::orderBy('name')->get(),
        ]);
    }
}
