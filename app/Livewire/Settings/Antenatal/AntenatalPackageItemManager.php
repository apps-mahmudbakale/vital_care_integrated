<?php

namespace App\Livewire\Settings\Antenatal;

use App\Models\AntenatalPackage;
use App\Models\AntenatalPackageItem;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Models\Drug;
use Livewire\Component;

class AntenatalPackageItemManager extends Component
{
    public $package;
    public $items = [];
    
    // Form fields
    public $service_type = 'lab_test'; // lab_test, procedure, radiology, drug
    public $service_id;
    public $limit;

    public function mount(AntenatalPackage $package)
    {
        $this->package = $package;
        $this->refreshItems();
    }

    public function refreshItems()
    {
        $this->items = $this->package->items()->with('itemable')->get();
    }

    public function addItem()
    {
        $this->validate([
            'service_type' => 'required|in:lab_test,procedure,radiology_test,drug',
            'service_id' => 'required',
            'limit' => 'nullable|integer|min:1',
        ]);

        $modelClass = $this->getModelClass($this->service_type);

        // Check if already exists
        $exists = $this->package->items()
            ->where('itemable_type', $modelClass)
            ->where('itemable_id', $this->service_id)
            ->exists();

        if ($exists) {
            $this->addError('service_id', 'This service is already in the package.');
            return;
        }

        AntenatalPackageItem::create([
            'antenatal_package_id' => $this->package->id,
            'itemable_type' => $modelClass,
            'itemable_id' => $this->service_id,
            'limit' => $this->limit === '' ? null : $this->limit,
        ]);

        $this->reset(['service_id', 'limit']);
        $this->refreshItems();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Service added to package.']);
    }

    public function removeItem($itemId)
    {
        AntenatalPackageItem::destroy($itemId);
        $this->refreshItems();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Service removed from package.']);
    }

    public function getAvailableServicesProperty()
    {
        if ($this->service_type === 'lab_test') {
            return LabTest::orderBy('name')->get();
        } elseif ($this->service_type === 'procedure') {
            return Procedure::orderBy('name')->get();
        } elseif ($this->service_type === 'radiology_test') {
           return RadiologyTest::orderBy('name')->get();
        } elseif ($this->service_type === 'drug') {
            return Drug::orderBy('name')->get();
        }
        return [];
    }

    private function getModelClass($type)
    {
        return match($type) {
            'lab_test' => LabTest::class,
            'procedure' => Procedure::class,
            'radiology_test' => RadiologyTest::class,
            'drug' => Drug::class,
        };
    }

    public function render()
    {
        return view('livewire.settings.antenatal.antenatal-package-item-manager');
    }
}
