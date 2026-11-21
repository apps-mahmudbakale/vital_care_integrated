<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisSession;
use App\Services\DialysisSessionService;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Hosts the session-scoped tabs and the lifecycle action menu.
 *
 * All state transitions are delegated to DialysisSessionService so billing and
 * audit side effects stay atomic with the status change.
 */
class SessionProfile extends Component
{
    public DialysisSession $dialysisSession;

    public bool $showCompleteForm = false;
    public string $outcome = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
    }

    public function startSession(): void
    {
        $this->authorize('update-dialysis');

        try {
            $this->dialysisSession = app(DialysisSessionService::class)->start($this->dialysisSession);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session started.']);
    }

    public function openCompleteForm(): void
    {
        $this->authorize('update-dialysis');
        $this->showCompleteForm = true;
    }

    public function completeSession(): void
    {
        $this->authorize('update-dialysis');

        $validated = $this->validate([
            'outcome' => ['required', Rule::in(array_keys(DialysisSession::OUTCOMES))],
        ]);

        try {
            $this->dialysisSession = app(DialysisSessionService::class)
                ->complete($this->dialysisSession, $validated['outcome']);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->showCompleteForm = false;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session completed.']);
    }

    public function cancelSession(): void
    {
        $this->authorize('update-dialysis');

        try {
            $this->dialysisSession = app(DialysisSessionService::class)->cancel($this->dialysisSession);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session cancelled and bill voided.']);
    }

    public function render()
    {
        $this->dialysisSession->loadMissing(['bills', 'station', 'machine', 'prescription', 'machineInfo']);

        return view('livewire.dialysis.session-profile', [
            'bills' => $this->dialysisSession->bills()->with('payments')->get(),
        ]);
    }
}
