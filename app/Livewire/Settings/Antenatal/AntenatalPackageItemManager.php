<?php

namespace App\Livewire\Settings\Antenatal;

use App\Models\AntenatalPackage;
use App\Models\AntenatalPackageItem;
use App\Models\Drug;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Services\AntenatalPackageTariffService;
use Livewire\Component;

class AntenatalPackageItemManager extends Component
{
    public $package;
    public $items = [];

    // Form fields
    public $service_type = 'lab_test'; // lab_test, radiology_test, procedure, drug
    public $service_id;
    public $limit;
    public $editingItemId = null;

    public function mount(AntenatalPackage $package)
    {
        $this->guard('read-settings');
        $this->package = $package;
        $this->refreshItems();
    }

    public function refreshItems()
    {
        $this->items = $this->package->items()->with('itemable')->get();
    }

    public function updatedServiceType()
    {
        $this->service_id = null;
        $this->resetErrorBag('service_id');
    }

    public function addItem()
    {
        $this->saveItem();
    }

    public function saveItem()
    {
        $this->guard('update-settings');

        $this->validate([
            'service_type' => 'required|in:lab_test,procedure,radiology_test,drug',
            'service_id' => 'required',
            'limit' => 'nullable|integer|min:1',
        ]);

        $modelClass = $this->getModelClass($this->service_type);
        $limit = ($this->limit === '' || $this->limit === null) ? null : (int) $this->limit;

        $exists = $this->package->items()
            ->where('itemable_type', $modelClass)
            ->where('itemable_id', $this->service_id)
            ->when($this->editingItemId, fn ($query) => $query->whereKeyNot($this->editingItemId))
            ->exists();

        if ($exists) {
            $this->addError('service_id', 'This service is already in the package.');
            return;
        }

        if ($this->editingItemId) {
            $item = AntenatalPackageItem::findOrFail($this->editingItemId);
            $item->update([
                'itemable_type' => $modelClass,
                'itemable_id' => $this->service_id,
                'limit' => $limit,
            ]);
            $message = 'Service updated in package.';
        } else {
            $item = AntenatalPackageItem::create([
                'antenatal_package_id' => $this->package->id,
                'itemable_type' => $modelClass,
                'itemable_id' => $this->service_id,
                'limit' => $limit,
            ]);
            $message = 'Service added to package.';
        }

        app(AntenatalPackageTariffService::class)->syncItem($item);

        $this->resetForm();
        $this->refreshItems();
        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
    }

    public function editItem($itemId)
    {
        $this->guard('update-settings');

        $item = AntenatalPackageItem::where('antenatal_package_id', $this->package->id)
            ->findOrFail($itemId);

        $this->editingItemId = $item->id;
        $this->service_type = $this->serviceTypeFor($item->itemable_type);
        $this->service_id = $item->itemable_id;
        $this->limit = $item->limit;
    }

    public function removeItem($itemId)
    {
        $this->guard('update-settings');

        AntenatalPackageItem::where('antenatal_package_id', $this->package->id)
            ->findOrFail($itemId)
            ->delete();

        if ($this->editingItemId == $itemId) {
            $this->resetForm();
        }

        $this->refreshItems();
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Service removed from package.']);
    }

    public function syncTariffs()
    {
        $this->guard('update-settings');
        app(AntenatalPackageTariffService::class)->syncAll($this->package->fresh());
        $this->refreshItems();

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Service tariffs synced.']);
    }

    public function tariffStatus(AntenatalPackageItem $item): array
    {
        return app(AntenatalPackageTariffService::class)->itemStatus($item);
    }

    public function getAvailableServicesProperty()
    {
        return match ($this->service_type) {
            'lab_test' => LabTest::orderBy('name')->get(),
            'procedure' => Procedure::orderBy('name')->get(),
            'radiology_test' => RadiologyTest::orderBy('name')->get(),
            'drug' => Drug::orderBy('name')->get(),
            default => collect(),
        };
    }

    private function resetForm(): void
    {
        $this->service_type = 'lab_test';
        $this->service_id = null;
        $this->limit = null;
        $this->editingItemId = null;
        $this->resetErrorBag();
    }

    private function getModelClass($type)
    {
        return match ($type) {
            'lab_test' => LabTest::class,
            'procedure' => Procedure::class,
            'radiology_test' => RadiologyTest::class,
            'drug' => Drug::class,
        };
    }

    private function serviceTypeFor(string $modelClass): string
    {
        return match ($modelClass) {
            LabTest::class => 'lab_test',
            Procedure::class => 'procedure',
            RadiologyTest::class => 'radiology_test',
            Drug::class => 'drug',
            default => 'lab_test',
        };
    }

    public function render()
    {
        return view('livewire.settings.antenatal.antenatal-package-item-manager');
    }

    private function guard(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }
}
