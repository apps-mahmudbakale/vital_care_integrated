<?php

namespace App\Livewire\Settings;

use App\Models\OphthalmologyProcedure;
use Livewire\Component;
use Livewire\WithPagination;

class OphthalmologyProceduresManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $price = 0.00;
    public $description;
    public $is_active = true;

    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'name' => 'required|min:2|max:255',
        'price' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'is_active' => 'boolean',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $procedure = OphthalmologyProcedure::find($this->editingId);
            $procedure->update([
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Procedure updated successfully.']);
        } else {
            OphthalmologyProcedure::create([
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Procedure created successfully.']);
        }

        $this->dispatch('hide-procedure-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-procedure-modal');
    }

    public function edit($id)
    {
        $procedure = OphthalmologyProcedure::findOrFail($id);
        $this->editingId = $id;
        $this->name = $procedure->name;
        $this->price = $procedure->price;
        $this->description = $procedure->description;
        $this->is_active = $procedure->is_active;
        $this->dispatch('show-procedure-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            OphthalmologyProcedure::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Procedure deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->name = '';
        $this->price = 0.00;
        $this->description = '';
        $this->is_active = true;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $procedures = OphthalmologyProcedure::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.settings.ophthalmology-procedures-manager', [
            'procedures' => $procedures,
        ]);
    }
}
