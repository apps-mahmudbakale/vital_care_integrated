<?php

namespace App\Livewire\Settings;

use App\Models\Dialysis;
use Livewire\Component;

class DialysisManager extends Component
{
    public $dialysisList = [];
    public $name = '';
    public $price = '';
    public $description = '';
    public $editingId = null;
    public $showForm = false;

    public function mount()
    {
        $this->loadList();
    }

    public function loadList()
    {
        $this->dialysisList = Dialysis::orderBy('name')->get()->toArray();
    }

    public function openCreate()
    {
        $this->reset(['name', 'price', 'description', 'editingId']);
        $this->showForm = true;
    }

    public function edit($id)
    {
        $item = Dialysis::findOrFail($id);
        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->price = $item->price;
        $this->description = $item->description;
        $this->showForm = true;
    }

    public function save()
    {
        $this->validate([
            'name'  => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        if ($this->editingId) {
            Dialysis::findOrFail($this->editingId)->update([
                'name'        => $this->name,
                'price'       => $this->price,
                'description' => $this->description,
            ]);
            $msg = 'Dialysis type updated.';
        } else {
            Dialysis::create([
                'name'        => $this->name,
                'price'       => $this->price,
                'description' => $this->description,
            ]);
            $msg = 'Dialysis type added.';
        }

        $this->reset(['name', 'price', 'description', 'editingId', 'showForm']);
        $this->loadList();
        $this->dispatch('notify', ['type' => 'success', 'message' => $msg]);
    }

    public function delete($id)
    {
        Dialysis::findOrFail($id)->delete();
        $this->loadList();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Dialysis type deleted.']);
    }

    public function cancel()
    {
        $this->reset(['name', 'price', 'description', 'editingId', 'showForm']);
    }

    public function render()
    {
        return view('livewire.settings.dialysis-manager');
    }
}
