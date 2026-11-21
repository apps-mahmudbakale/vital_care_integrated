<?php

namespace App\Livewire\Dialysis;

use App\Models\Consumable;
use App\Models\DialysisDisinfectionLog;
use App\Models\DialysisDisinfectionType;
use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use Livewire\Component;

/**
 * Disinfection records for machines, optionally linked to the treatment that
 * prompted them. The session link is explicit — unlike the Cynox form, it is
 * never silently dropped.
 */
class DisinfectionLogs extends Component
{
    public ?string $sessionId = null;
    public ?string $disinfectantConsumableId = null;
    public string $performedAt = '';
    public string $comment = '';
    public bool $complete = true;
    public bool $passed = false;

    /** @var array<int, int|string> */
    public array $selectedMachines = [];
    /** @var array<int, int|string> */
    public array $selectedTypes = [];

    public function mount(): void
    {
        $this->authorize('read-dialysis');
        $this->performedAt = now()->format('Y-m-d\TH:i');
    }

    public function addLog(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'sessionId' => ['nullable', 'exists:dialysis_sessions,id'],
            'disinfectantConsumableId' => ['nullable', 'exists:consumables,id'],
            'performedAt' => ['required', 'date'],
            'comment' => ['nullable', 'string'],
            'selectedMachines' => ['required', 'array', 'min:1'],
            'selectedTypes' => ['required', 'array', 'min:1'],
        ]);

        $log = DialysisDisinfectionLog::create([
            'dialysis_session_id' => $this->sessionId ?: null,
            'disinfectant_consumable_id' => $this->disinfectantConsumableId ?: null,
            'performed_at' => $this->performedAt,
            'comment' => $this->comment !== '' ? $this->comment : null,
            'complete' => $this->complete,
            'passed' => $this->passed,
            'done_by_id' => auth()->id(),
        ]);

        $log->machines()->sync($this->selectedMachines);
        $log->types()->sync($this->selectedTypes);

        $this->reset(['sessionId', 'disinfectantConsumableId', 'comment', 'selectedMachines', 'selectedTypes']);
        $this->performedAt = now()->format('Y-m-d\TH:i');
        $this->complete = true;
        $this->passed = false;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Disinfection log recorded.']);
    }

    public function reviewLog(int $logId, bool $passed): void
    {
        $this->authorize('update-dialysis');

        DialysisDisinfectionLog::findOrFail($logId)->update([
            'reviewed_by_id' => auth()->id(),
            'passed' => $passed,
            'complete' => true,
        ]);
    }

    public function render()
    {
        return view('livewire.dialysis.disinfection-logs', [
            'logs' => DialysisDisinfectionLog::with([
                'session.patient.user',
                'disinfectant',
                'machines',
                'types',
                'doneBy',
                'reviewedBy',
            ])->latest('performed_at')->get(),
            'machines' => DialysisMachine::orderBy('serial_no')->get(),
            'types' => DialysisDisinfectionType::where('active', true)->orderBy('name')->get(),
            'consumables' => Consumable::where('is_active', true)->orderBy('name')->get(),
            'sessions' => DialysisSession::with('patient.user')->latest('scheduled_at')->limit(100)->get(),
        ]);
    }
}
