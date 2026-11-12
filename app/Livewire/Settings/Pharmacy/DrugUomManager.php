<?php

namespace App\Livewire\Settings\Pharmacy;

use App\Models\DrugUom;
use Livewire\Component;
use Livewire\WithPagination;

class DrugUomManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $abbreviation;
    public $description;
    public $is_active = true;
    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'name' => 'required|min:2|max:255',
        'abbreviation' => 'nullable|max:10',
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
            $drugUom = DrugUom::find($this->editingId);
            $drugUom->update([
                'name' => $this->name,
                'abbreviation' => $this->abbreviation,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'UOM updated successfully.']);
            \App\Services\PharmacyAuditService::log('drug_uom_updated', 'pharmacy_settings', 'drug_uom', $this->editingId, "UOM updated: {$this->name}");
        } else {
            DrugUom::create([
                'name' => $this->name,
                'abbreviation' => $this->abbreviation,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'UOM created successfully.']);
            \App\Services\PharmacyAuditService::log('drug_uom_created', 'pharmacy_settings', 'drug_uom', null, "UOM created: {$this->name}");
        }

        $this->dispatch('hide-drug-uom-modal');
        $this->cancelEdit();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-drug-uom-modal');
    }

    public function edit($id)
    {
        $drugUom = DrugUom::findOrFail($id);
        $this->editingId = $id;
        $this->name = $drugUom->name;
        $this->abbreviation = $drugUom->abbreviation;
        $this->description = $drugUom->description;
        $this->is_active = $drugUom->is_active;
        $this->dispatch('show-drug-uom-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            $drugUom = DrugUom::find($this->deletingId);
            if (\App\Models\Drug::where('drug_uom_id', $this->deletingId)->exists()) {
                $this->dispatch('notify', ['type' => 'warning', 'message' => 'Cannot delete: UOM is referenced by existing drugs. Deactivate instead.']);
                $drugUom->update(['is_active' => false]);
            } else {
                $drugUom->delete();
            }
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'UOM deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->name = '';
        $this->abbreviation = '';
        $this->description = '';
        $this->is_active = true;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $drugUoms = DrugUom::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(5);

        return view('livewire.settings.pharmacy.drug-uom-manager', [
            'drugUoms' => $drugUoms,
        ]);
    }
}
