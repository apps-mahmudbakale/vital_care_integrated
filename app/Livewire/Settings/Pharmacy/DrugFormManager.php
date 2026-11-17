<?php

namespace App\Livewire\Settings\Pharmacy;

use App\Models\DrugForm;
use Livewire\Component;
use Livewire\WithPagination;

class DrugFormManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $description;
    public $is_active = true;
    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'name' => 'required|min:2|max:255',
        'description' => 'nullable|max:1000',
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
            $drugForm = DrugForm::find($this->editingId);
            $drugForm->update([
                'name' => $this->name,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug form updated successfully.']);
            \App\Services\PharmacyAuditService::log('drug_form_updated', 'pharmacy_settings', 'drug_form', $this->editingId, "Drug form updated: {$this->name}");
        } else {
            DrugForm::create([
                'name' => $this->name,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug form created successfully.']);
            \App\Services\PharmacyAuditService::log('drug_form_created', 'pharmacy_settings', 'drug_form', null, "Drug form created: {$this->name}");
        }

        $this->dispatch('hide-drug-form-modal');
        $this->cancelEdit();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-drug-form-modal');
    }

    public function edit($id)
    {
        $drugForm = DrugForm::findOrFail($id);
        $this->editingId = $id;
        $this->name = $drugForm->name;
        $this->description = $drugForm->description;
        $this->is_active = $drugForm->is_active;
        $this->dispatch('show-drug-form-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            $drugForm = DrugForm::find($this->deletingId);
            // Prefer deactivation over deletion if referenced by drugs
            // For now, delete only if not referenced
            if (\App\Models\Drug::where('drug_form_id', $this->deletingId)->exists()) {
                $this->dispatch('notify', ['type' => 'warning', 'message' => 'Cannot delete: form is referenced by existing drugs. Deactivate instead.']);
                $drugForm->update(['is_active' => false]);
            } else {
                $drugForm->delete();
            }
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug form deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->name = '';
        $this->description = '';
        $this->is_active = true;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $drugForms = DrugForm::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(5);

        return view('livewire.settings.pharmacy.drug-form-manager', [
            'drugForms' => $drugForms,
        ]);
    }
}
