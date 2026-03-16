<?php

namespace App\Livewire\Settings\Inventory;

use App\Models\ConsumableCategory;
use Livewire\Component;
use Livewire\WithPagination;

class ConsumableCategoryManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name;
    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'name' => 'required|min:2|max:255',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $category = ConsumableCategory::find($this->editingId);
            $category->update([
                'name' => $this->name,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable Category updated successfully.']);
        } else {
            ConsumableCategory::create([
                'name' => $this->name,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable Category created successfully.']);
        }

        $this->dispatch('hide-category-modal');
        $this->resetForm();
    }

    public function create()
    {
        $this->resetForm();
        $this->dispatch('show-category-modal');
    }

    public function edit($id)
    {
        $category = ConsumableCategory::findOrFail($id);
        $this->editingId = $id;
        $this->name = $category->name;
        $this->dispatch('show-category-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            ConsumableCategory::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable Category deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    protected function resetForm()
    {
        $this->name = '';
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $categories = ConsumableCategory::where('name', 'like', '%' . $this->search . '%')
            ->latest()
            ->paginate(5);

        return view('livewire.settings.inventory.consumable-category-manager', [
            'categories' => $categories
        ]);
    }
}
