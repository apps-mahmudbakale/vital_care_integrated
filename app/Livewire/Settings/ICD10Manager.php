<?php

namespace App\Livewire\Settings;

use App\Models\ICD10;
use Livewire\Component;
use Livewire\WithPagination;

class Icd10Manager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    // Form fields
    public $name;
    public $number;
    public $group;

    protected $rules = [
        'name' => 'required|string|max:255',
        'number' => 'required|string|max:100',
        'group' => 'nullable|string|max:255',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-icd10-modal');
    }

    public function edit($id)
    {
        $icd = ICD10::findOrFail($id);
        $this->editingId = $id;
        $this->name = $icd->name;
        $this->number = $icd->number;
        $this->group = $icd->group;
        $this->dispatch('show-icd10-modal');
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $icd = ICD10::find($this->editingId);
            $icd->update([
                'name' => $this->name,
                'number' => $this->number,
                'group' => $this->group,
            ]);
        } else {
            ICD10::create([
                'name' => $this->name,
                'number' => $this->number,
                'group' => $this->group,
            ]);
        }

        $this->dispatch('hide-icd10-modal');
        $this->resetForm();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'ICD10 code saved successfully.']);
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            ICD10::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'ICD10 code deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->name = '';
        $this->number = '';
        $this->group = '';
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $icd10s = ICD10::where('name', 'like', '%' . $this->search . '%')
            ->orWhere('number', 'like', '%' . $this->search . '%')
            ->orWhere('group', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(10);

        return view('livewire.settings.icd10-manager', [
            'icd10s' => $icd10s
        ]);
    }
}
