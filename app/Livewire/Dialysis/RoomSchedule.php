<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Services\DialysisSessionService;
use Livewire\Component;

class RoomSchedule extends Component
{
    public DialysisSession $dialysisSession;

    public $station_id = '';
    public $scheduled_start = '';
    public $scheduled_end = '';
    public $machine_id = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->station_id = $dialysisSession->station_id ?? '';
        $this->scheduled_start = $dialysisSession->scheduled_start?->format('Y-m-d\TH:i') ?? '';
        $this->scheduled_end = $dialysisSession->scheduled_end?->format('Y-m-d\TH:i') ?? '';
        $this->machine_id = $dialysisSession->machine_id ?? '';
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $validated = $this->validate([
            'station_id' => ['required', 'exists:dialysis_stations,id'],
            'scheduled_start' => ['required', 'date'],
            'scheduled_end' => ['required', 'date', 'after:scheduled_start'],
            'machine_id' => ['nullable', 'exists:dialysis_machines,id'],
        ]);

        try {
            app(DialysisSessionService::class)->setRoom($this->dialysisSession, $validated);
        } catch (\InvalidArgumentException $exception) {
            $this->addError('station_id', $exception->getMessage());

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Room and schedule updated.']);
    }

    public function render()
    {
        $branchId = $this->dialysisSession->branch_id;
        $stations = DialysisStation::where('branch_id', $branchId)->where('active', true)->orderBy('name')->get();
        $machines = DialysisMachine::where('branch_id', $branchId)->orderBy('serial_no')->get();

        return view('livewire.dialysis.room-schedule', compact('stations', 'machines'));
    }
}
