<?php

namespace App\Livewire\Settings\Pharmacy;

use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\DrugForm;
use App\Models\DrugGeneric;
use App\Models\DrugManufacturer;
use App\Models\DrugUom;
use Livewire\Component;
use Livewire\WithPagination;

class DrugManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $drug_category_id;
    public $generic_id;
    public $drug_form_id;
    public $drug_uom_id;
    public $manufacturer_id;
    public $name;
    public $weight;
    public $price = '';
    public $threshold = '10';
    public $is_active = true;

    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'drug_category_id' => 'required|exists:drug_categories,id',
        'generic_id'       => 'nullable|exists:drug_generics,id',
        'drug_form_id'     => 'nullable|exists:drug_forms,id',
        'drug_uom_id'      => 'nullable|exists:drug_uoms,id',
        'manufacturer_id'  => 'nullable|exists:drug_manufacturers,id',
        'name'             => 'required|min:2|max:255',
        'weight'           => 'nullable|string|max:255',
        'price'            => 'required|string',
        'threshold'        => 'required|string',
        'is_active'        => 'boolean',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        $data = [
            'drug_category_id' => $this->drug_category_id,
            'generic_id'       => $this->generic_id,
            'drug_form_id'     => $this->drug_form_id,
            'drug_uom_id'      => $this->drug_uom_id,
            'manufacturer_id' => $this->manufacturer_id,
            'name'             => $this->name,
            'weight'           => $this->weight,
            'price'            => $this->price,
            'threshold'        => $this->threshold,
            'is_active'        => $this->is_active,
        ];

        if ($this->editingId) {
            Drug::find($this->editingId)->update($data);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug updated successfully.']);
            \App\Services\PharmacyAuditService::logDrugUpdated($this->editingId, $this->name, ['form' => $this->drug_form_id, 'uom' => $this->drug_uom_id, 'manufacturer' => $this->manufacturer_id]);
        } else {
            $drug = Drug::create($data);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug created successfully.']);
            \App\Services\PharmacyAuditService::logDrugCreated($drug->id, $this->name);
        }

        $this->dispatch('hide-drug-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-drug-modal');
    }

    public function edit($id)
    {
        $drug = Drug::findOrFail($id);
        $this->editingId          = $id;
        $this->drug_category_id   = $drug->drug_category_id;
        $this->generic_id         = $drug->generic_id;
        $this->drug_form_id       = $drug->drug_form_id;
        $this->drug_uom_id        = $drug->drug_uom_id;
        $this->manufacturer_id  = $drug->manufacturer_id;
        $this->name               = $drug->name;
        $this->weight             = $drug->weight;
        $this->price              = $drug->price;
        $this->threshold          = $drug->threshold;
        $this->is_active          = $drug->is_active;
        $this->dispatch('show-drug-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            $drug = Drug::find($this->deletingId);
            $drug?->delete();
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Drug deleted successfully.']);
            \App\Services\PharmacyAuditService::log('drug_deleted', 'drug_catalog', 'drug', $this->deletingId, 'Drug deleted');
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->drug_category_id = null;
        $this->generic_id       = null;
        $this->drug_form_id     = null;
        $this->drug_uom_id      = null;
        $this->manufacturer_id = null;
        $this->name             = '';
        $this->weight           = '';
        $this->price            = '';
        $this->threshold        = '10';
        $this->is_active        = true;
        $this->editingId        = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $drugs = Drug::with(['category', 'generic', 'drugForm', 'drugUom', 'manufacturer'])
            ->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhereHas('generic', function ($q2) {
                      $q2->where('name', 'like', '%' . $this->search . '%');
                  });
            })
            ->latest()
            ->paginate(5);

        $categories = DrugCategory::orderBy('name')->get();
        $generics   = DrugGeneric::orderBy('name')->get();
        $drugForms = DrugForm::where('is_active', true)->orderBy('name')->get();
        $drugUoms  = DrugUom::where('is_active', true)->orderBy('name')->get();
        $manufacturers = DrugManufacturer::where('is_active', true)->orderBy('name')->get();

        return view('livewire.settings.pharmacy.drug-manager', [
            'drugs'       => $drugs,
            'categories' => $categories,
            'generics'    => $generics,
            'drugForms'   => $drugForms,
            'drugUoms'    => $drugUoms,
            'manufacturers' => $manufacturers,
        ]);
    }
}
