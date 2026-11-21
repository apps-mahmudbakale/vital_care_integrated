<?php

namespace App\Livewire\Settings;

use App\Models\MedicalReportCatalog;
use App\Services\MedicalReportService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class MedicalReportCategories extends Component
{
    use WithPagination;

    public bool $showForm = false;
    public $editingId = null;
    public string $name = '';
    public string $description = '';
    public $price = 0;
    public bool $active = true;

    public function openForm(): void
    {
        $this->authorize('update-settings');
        $this->reset(['editingId', 'name', 'description', 'price', 'active']);
        $this->price = 0;
        $this->active = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('update-settings');
        $catalog = MedicalReportCatalog::findOrFail($id);

        $this->editingId = $catalog->id;
        $this->name = $catalog->name;
        $this->description = $catalog->description ?? '';
        $this->price = $catalog->price;
        $this->active = $catalog->active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize('update-settings');

        $this->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('medical_report_catalog', 'name')->ignore($this->editingId)->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);

        app(MedicalReportService::class)->saveCatalog([
            'name' => $this->name,
            'description' => $this->description ?: null,
            'price' => $this->price,
            'active' => $this->active,
            'branch_id' => session('active_branch_id'),
        ], $this->editingId ? MedicalReportCatalog::findOrFail($this->editingId) : null);

        $this->reset(['showForm', 'editingId', 'name', 'description', 'price', 'active']);
        $this->price = 0;
        $this->active = true;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report category saved.']);
    }

    public function toggle(int $id): void
    {
        $this->authorize('update-settings');
        $catalog = MedicalReportCatalog::findOrFail($id);

        app(MedicalReportService::class)->saveCatalog(['active' => !$catalog->active], $catalog);

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Category status updated.']);
    }

    public function delete(int $id): void
    {
        $this->authorize('delete-settings');
        MedicalReportCatalog::findOrFail($id)->delete();

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report category removed.']);
    }

    public function render()
    {
        return view('livewire.settings.medical-report-categories', [
            'categories' => MedicalReportCatalog::orderBy('name')->paginate(15),
        ]);
    }
}
