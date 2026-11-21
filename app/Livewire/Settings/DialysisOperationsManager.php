<?php

namespace App\Livewire\Settings;

use App\Models\DialysisDisinfectionType;
use App\Models\DialysisMachine;
use App\Models\DialysisStation;
use Livewire\Component;

/**
 * Branch-scoped catalogue manager for the stations (chairs/rooms) and
 * machines referenced by dialysis sessions. Historical records are preserved:
 * an item with sessions cannot be deleted.
 */
class DialysisOperationsManager extends Component
{
    public array $stations = [];
    public array $machines = [];
    public array $disinfectionTypes = [];

    public array $stationForm = [
        'id' => null,
        'name' => '',
        'code' => '',
        'capacity' => 1,
        'active' => true,
    ];
    public array $machineForm = [
        'id' => null,
        'serial_no' => '',
        'description' => '',
        'status' => 'active',
    ];

    public array $typeForm = [
        'id' => null,
        'name' => '',
        'active' => true,
    ];

    public bool $showStationForm = false;
    public bool $showMachineForm = false;
    public bool $showTypeForm = false;

    public const MACHINE_STATUSES = [
        'active' => 'Active',
        'maintenance' => 'Maintenance',
        'out_of_service' => 'Out of service',
    ];

    public function mount()
    {
        $this->authorize('read-settings');
        $this->loadLists();
    }

    public function loadLists(): void
    {
        $this->stations = DialysisStation::orderBy('name')->get()->toArray();
        $this->machines = DialysisMachine::orderBy('serial_no')->get()->toArray();
        $this->disinfectionTypes = DialysisDisinfectionType::orderBy('name')->get()->toArray();
    }

    // -- Stations ---------------------------------------------------------

    public function openStationCreate(): void
    {
        $this->authorize('update-settings');
        $this->stationForm = ['id' => null, 'name' => '', 'code' => '', 'capacity' => 1, 'active' => true];
        $this->showStationForm = true;
    }

    public function editStation(int $id): void
    {
        $this->authorize('update-settings');
        $station = DialysisStation::findOrFail($id);
        $this->stationForm = [
            'id' => $station->id,
            'name' => $station->name,
            'code' => $station->code ?? '',
            'capacity' => $station->capacity,
            'active' => (bool) $station->active,
        ];
        $this->showStationForm = true;
    }

    public function saveStation(): void
    {
        $this->authorize('update-settings');

        $this->validate([
            'stationForm.name' => ['required', 'string', 'max:255'],
            'stationForm.code' => ['nullable', 'string', 'max:50'],
            'stationForm.capacity' => ['required', 'integer', 'min:1'],
            'stationForm.active' => ['boolean'],
        ]);

        $data = [
            'name' => $this->stationForm['name'],
            'code' => $this->stationForm['code'] !== '' ? $this->stationForm['code'] : null,
            'capacity' => $this->stationForm['capacity'],
            'active' => $this->stationForm['active'],
        ];

        if ($this->stationForm['id']) {
            DialysisStation::findOrFail($this->stationForm['id'])->update($data);
            $message = 'Station updated.';
        } else {
            DialysisStation::create($data);
            $message = 'Station added.';
        }

        $this->showStationForm = false;
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
    }

    public function deleteStation(int $id): void
    {
        $this->authorize('update-settings');

        $station = DialysisStation::findOrFail($id);
        if ($station->sessions()->exists()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'This station has dialysis sessions and cannot be deleted.',
            ]);

            return;
        }

        $station->delete();
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Station deleted.']);
    }

    public function cancelStation(): void
    {
        $this->showStationForm = false;
    }

    // -- Machines ---------------------------------------------------------

    public function openMachineCreate(): void
    {
        $this->authorize('update-settings');
        $this->machineForm = ['id' => null, 'serial_no' => '', 'description' => '', 'status' => 'active'];
        $this->showMachineForm = true;
    }

    public function editMachine(int $id): void
    {
        $this->authorize('update-settings');
        $machine = DialysisMachine::findOrFail($id);
        $this->machineForm = [
            'id' => $machine->id,
            'serial_no' => $machine->serial_no,
            'description' => $machine->description ?? '',
            'status' => $machine->status,
        ];
        $this->showMachineForm = true;
    }

    public function saveMachine(): void
    {
        $this->authorize('update-settings');

        $this->validate([
            'machineForm.serial_no' => ['required', 'string', 'max:255'],
            'machineForm.description' => ['nullable', 'string', 'max:500'],
            'machineForm.status' => ['required', 'in:' . implode(',', array_keys(self::MACHINE_STATUSES))],
        ]);

        $data = [
            'serial_no' => $this->machineForm['serial_no'],
            'description' => $this->machineForm['description'] !== '' ? $this->machineForm['description'] : null,
            'status' => $this->machineForm['status'],
        ];

        if ($this->machineForm['id']) {
            DialysisMachine::findOrFail($this->machineForm['id'])->update($data);
            $message = 'Machine updated.';
        } else {
            DialysisMachine::create($data);
            $message = 'Machine added.';
        }

        $this->showMachineForm = false;
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
    }

    public function deleteMachine(int $id): void
    {
        $this->authorize('update-settings');

        $machine = DialysisMachine::findOrFail($id);
        if ($machine->sessions()->exists()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'This machine has dialysis sessions and cannot be deleted.',
            ]);

            return;
        }

        $machine->delete();
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Machine deleted.']);
    }

    public function cancelMachine(): void
    {
        $this->showMachineForm = false;
    }

    // -- Disinfection types ----------------------------------------------

    public function openTypeCreate(): void
    {
        $this->authorize('update-settings');
        $this->typeForm = ['id' => null, 'name' => '', 'active' => true];
        $this->showTypeForm = true;
    }

    public function editType(int $id): void
    {
        $this->authorize('update-settings');
        $type = DialysisDisinfectionType::findOrFail($id);
        $this->typeForm = [
            'id' => $type->id,
            'name' => $type->name,
            'active' => (bool) $type->active,
        ];
        $this->showTypeForm = true;
    }

    public function saveType(): void
    {
        $this->authorize('update-settings');

        $this->validate([
            'typeForm.name' => ['required', 'string', 'max:255'],
            'typeForm.active' => ['boolean'],
        ]);

        $data = ['name' => $this->typeForm['name'], 'active' => $this->typeForm['active']];

        if ($this->typeForm['id']) {
            DialysisDisinfectionType::findOrFail($this->typeForm['id'])->update($data);
            $message = 'Disinfection type updated.';
        } else {
            DialysisDisinfectionType::create($data);
            $message = 'Disinfection type added.';
        }

        $this->showTypeForm = false;
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
    }

    public function deleteType(int $id): void
    {
        $this->authorize('update-settings');

        $type = DialysisDisinfectionType::findOrFail($id);
        if ($type->logs()->exists()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'This disinfection type is used by log records and cannot be deleted.',
            ]);

            return;
        }

        $type->delete();
        $this->loadLists();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Disinfection type deleted.']);
    }

    public function cancelType(): void
    {
        $this->showTypeForm = false;
    }

    public function render()
    {
        return view('livewire.settings.dialysis-operations-manager');
    }
}
