<?php

namespace App\Livewire\Settings;

use App\Models\Dialysis;
use Livewire\Component;

class DialysisManager extends Component
{
    public $dialysisList = [];
    public $name = '';
    public $price = '';
    public $registrationFee = 0;
    public $description = '';
    public $editingId = null;
    public $showForm = false;

    public function mount()
    {
        $this->authorize('read-settings');
        $this->loadList();
    }

    public function loadList()
    {
        $this->dialysisList = Dialysis::orderBy('name')->get()->toArray();
    }

    public function openCreate()
    {
        $this->authorize('update-settings');
        $this->reset(['name', 'price', 'registrationFee', 'description', 'editingId']);
        $this->showForm = true;
    }

    public function edit($id)
    {
        $this->authorize('update-settings');
        $item = Dialysis::findOrFail($id);
        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->price = $item->price;
        $this->registrationFee = $item->registration_fee ?? 0;
        $this->description = $item->description;
        $this->showForm = true;
    }

    public function save()
    {
        $this->authorize('update-settings');
        $this->validate([
            'name'  => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'registrationFee' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        if ($this->editingId) {
            Dialysis::findOrFail($this->editingId)->update([
                'name'             => $this->name,
                'price'            => $this->price,
                'registration_fee' => $this->registrationFee ?: 0,
                'description'      => $this->description,
            ]);
            $msg = 'Dialysis type updated.';
        } else {
            Dialysis::create([
                'name'             => $this->name,
                'price'            => $this->price,
                'registration_fee' => $this->registrationFee ?: 0,
                'description'      => $this->description,
            ]);
            $msg = 'Dialysis type added.';
        }

        $this->reset(['name', 'price', 'registrationFee', 'description', 'editingId', 'showForm']);
        $this->loadList();
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function delete($id)
    {
        $this->authorize('update-settings');

        $item = Dialysis::findOrFail($id);

        // Hard deletion cascades to every session and note for this type.
        // Keep historical treatment records intact instead.
        if ($item->sessions()->exists()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'This type has dialysis sessions and cannot be deleted.',
            ]);

            return;
        }

        $item->delete();
        $this->loadList();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Dialysis type deleted.']);
    }

    public function cancel()
    {
        $this->reset(['name', 'price', 'registrationFee', 'description', 'editingId', 'showForm']);
    }

    public function render()
    {
        return view('livewire.settings.dialysis-manager');
    }
}
