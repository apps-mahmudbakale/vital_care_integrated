<?php

namespace App\Livewire\Settings\Pharmacy;

use App\Models\DrugManufacturer;
use Livewire\Component;
use Livewire\WithPagination;

class DrugManufacturerManager extends Component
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
            $drugManufacturer = DrugManufacturer::find($this->editingId);
            $drugManufacturer->update([
                'name' => $this->name,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Manufacturer updated successfully.']);
            \App\Services\PharmacyAuditService::log('drug_manufacturer_updated', 'pharmacy_settings', 'drug_manufacturer', $this->editingId, "Manufacturer updated: {$this->name}");
        } else {
            DrugManufacturer::create([
                'name' => $this->name,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Manufacturer created successfully.']);
            \App\Services\PharmacyAuditService::log('drug_manufacturer_created', 'pharmacy_settings', 'drug_manufacturer', null, "Manufacturer created: {$this->name}");
        }

        $this->dispatch('hide-drug-manufacturer-modal');
        $this->cancelEdit();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-drug-manufacturer-modal');
    }

    public function edit($id)
    {
        $drugManufacturer = DrugManufacturer::findOrFail($id);
        $this->editingId = $id;
        $this->name = $drugManufacturer->name;
        $this->description = $drugManufacturer->description;
        $this->is_active = $drugManufacturer->is_active;
        $this->dispatch('show-drug-manufacturer-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            $drugManufacturer = DrugManufacturer::find($this->deletingId);
            if (\App\Models\Drug::where('manufacturer_id', $this->deletingId)->exists()) {
                $this->dispatch('notify', ['type' => 'warning', 'message' => 'Cannot delete: manufacturer is referenced by existing drugs. Deactivate instead.']);
                $drugManufacturer->update(['is_active' => false]);
            } else {
                $drugManufacturer->delete();
            }
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Manufacturer deleted successfully.']);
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
        $drugManufacturers = DrugManufacturer::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(5);

        return view('livewire.settings.pharmacy.drug-manufacturer-manager', [
            'drugManufacturers' => $drugManufacturers,
        ]);
    }
}
