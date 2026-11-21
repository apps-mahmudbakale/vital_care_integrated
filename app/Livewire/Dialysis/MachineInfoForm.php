<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use Livewire\Component;

class MachineInfoForm extends Component
{
    public DialysisSession $dialysisSession;

    public $machine_id = '';
    public $machine_conductivity = '';
    public $manual_conductivity = '';
    public $machine_temperature = '';
    public $ph = '';
    public bool $alarms_test_passed = false;
    public bool $pressure_holding_test_passed = false;
    public bool $recirculation_performed = false;

    private const FIELDS = [
        'machine_id', 'machine_conductivity', 'manual_conductivity',
        'machine_temperature', 'ph', 'alarms_test_passed',
        'pressure_holding_test_passed', 'recirculation_performed',
    ];

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->loadInfo();
    }

    private function loadInfo(): void
    {
        $info = $this->dialysisSession->machineInfo;

        if (!$info) {
            return;
        }

        foreach (self::FIELDS as $field) {
            $this->{$field} = $info->{$field};
        }
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $validated = $this->validate([
            'machine_id' => ['nullable', 'exists:dialysis_machines,id'],
            'machine_conductivity' => ['nullable', 'string', 'max:50'],
            'manual_conductivity' => ['nullable', 'string', 'max:50'],
            'machine_temperature' => ['nullable', 'string', 'max:50'],
            'ph' => ['nullable', 'string', 'max:50'],
            'alarms_test_passed' => ['boolean'],
            'pressure_holding_test_passed' => ['boolean'],
            'recirculation_performed' => ['boolean'],
        ]);

        $attributes = [];
        foreach (self::FIELDS as $field) {
            $attributes[$field] = $validated[$field] !== '' ? $validated[$field] : null;
        }

        $this->dialysisSession->machineInfo()->updateOrCreate(
            ['dialysis_session_id' => $this->dialysisSession->id],
            $attributes + [
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
            ]
        );

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Machine information saved.']);
    }

    public function render()
    {
        $machines = DialysisMachine::where('branch_id', $this->dialysisSession->branch_id)
            ->orderBy('serial_no')
            ->get();

        return view('livewire.dialysis.machine-info-form', compact('machines'));
    }
}
