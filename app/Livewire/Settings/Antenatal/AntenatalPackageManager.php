<?php

namespace App\Livewire\Settings\Antenatal;

use App\Models\AntenatalPackage;
use App\Services\AntenatalPackageTariffService;
use Livewire\Component;
use Livewire\WithPagination;

class AntenatalPackageManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $price = 0.00;
    public $description;
    public $status = true;

    public $search = '';
    public $statusFilter = '';
    public $editingId = null;
    public $deletingId = null;
    public $managingPackageId = null;

    protected $rules = [
        'name' => 'required|min:2|max:255',
        'price' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'status' => 'boolean',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->guard('update-settings');
        $this->validate();

        if ($this->editingId) {
            $package = AntenatalPackage::findOrFail($this->editingId);
            $package->update([
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'status' => $this->status,
            ]);
            $message = 'Antenatal Package updated successfully.';
        } else {
            $package = AntenatalPackage::create([
                'name' => $this->name,
                'price' => $this->price,
                'description' => $this->description,
                'status' => $this->status,
            ]);
            $message = 'Antenatal Package created successfully.';
        }

        app(AntenatalPackageTariffService::class)->syncAll($package);

        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
        $this->dispatch('hide-package-modal');
        $this->resetForm();
    }

    public function toggleStatus($id)
    {
        $this->guard('update-settings');

        $package = AntenatalPackage::findOrFail($id);
        $package->update(['status' => !$package->status]);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => $package->status ? 'Package enabled.' : 'Package disabled.',
        ]);
    }

    public function syncTariff($id)
    {
        $this->guard('update-settings');

        $package = AntenatalPackage::findOrFail($id);
        app(AntenatalPackageTariffService::class)->syncAll($package);

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Tariffs synced for this package.']);
    }

    public function create()
    {
        $this->guard('update-settings');
        $this->resetForm();
        $this->dispatch('show-package-modal');
    }

    public function edit($id)
    {
        $this->guard('read-settings');

        $package = AntenatalPackage::findOrFail($id);
        $this->editingId = $id;
        $this->name = $package->name;
        $this->price = $package->price;
        $this->description = $package->description;
        $this->status = $package->status;
        $this->dispatch('show-package-modal');
    }

    public function confirmDelete($id)
    {
        $this->guard('update-settings');
        $this->deletingId = $id;
    }

    public function delete()
    {
        $this->guard('update-settings');

        if ($this->deletingId) {
            AntenatalPackage::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Antenatal Package deleted successfully.']);
        }
    }

    public function manageItems($id)
    {
        $this->guard('read-settings');
        $this->managingPackageId = $id;
        $this->dispatch('show-items-modal');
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
        $this->status = true;
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $this->guard('read-settings');

        $packages = AntenatalPackage::query()
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', (bool) $this->statusFilter))
            ->latest()
            ->paginate(10);

        $tariffs = app(AntenatalPackageTariffService::class);

        return view('livewire.settings.antenatal.antenatal-package-manager', [
            'packages' => $packages,
            'tariffStatuses' => $packages->mapWithKeys(
                fn (AntenatalPackage $package) => [$package->id => $tariffs->packageStatus($package)]
            )->all(),
        ]);
    }

    private function guard(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission), 403);
    }
}
