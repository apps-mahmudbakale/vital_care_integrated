<?php

namespace App\Livewire\Settings\Inventory;

use App\Models\Consumable;
use App\Models\ConsumableCategory;
use Livewire\Component;
use Livewire\WithPagination;

class ConsumableManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $categoryId = '';
    
    // Form fields
    public $consumableId;
    public $name;
    public $category_id;
    public $price;
    public $threshold;
    public $is_active = true;

    // View state
    public $editingId = null;

    protected $rules = [
        'name' => 'required|string|max:255',
        'category_id' => 'required|exists:consumable_categories,id',
        'price' => 'required|numeric|min:0',
        'threshold' => 'required|integer|min:0',
        'is_active' => 'boolean',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $categories = ConsumableCategory::orderBy('name')->get();
        
        $consumables = Consumable::with(['category', 'batches'])
            ->when($this->search, function($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            })
            ->when($this->categoryId, function($q) {
                $q->where('category_id', $this->categoryId);
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.settings.inventory.consumable-manager', [
            'consumables' => $consumables,
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        $this->resetInput();
        $this->dispatch('show-consumable-modal');
    }

    public function edit($id)
    {
        $this->resetInput();
        $consumable = Consumable::findOrFail($id);
        $this->consumableId = $consumable->id;
        $this->editingId = $consumable->id;
        $this->name = $consumable->name;
        $this->category_id = $consumable->category_id;
        $this->price = $consumable->price;
        $this->threshold = $consumable->threshold;
        $this->is_active = $consumable->is_active;
        $this->dispatch('show-consumable-modal');
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $consumable = Consumable::findOrFail($this->editingId);
            $consumable->update([
                'name' => $this->name,
                'category_id' => $this->category_id,
                'price' => $this->price,
                'threshold' => $this->threshold,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable updated successfully.']);
        } else {
            Consumable::create([
                'name' => $this->name,
                'category_id' => $this->category_id,
                'price' => $this->price,
                'threshold' => $this->threshold,
                'is_active' => $this->is_active,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable created successfully.']);
        }

        $this->dispatch('hide-consumable-modal');
        $this->resetInput();
    }

    public function cancelEdit()
    {
        $this->resetInput();
    }

    private function resetInput()
    {
        $this->reset(['name', 'category_id', 'price', 'threshold', 'is_active', 'consumableId', 'editingId']);
        $this->resetErrorBag();
    }
}
