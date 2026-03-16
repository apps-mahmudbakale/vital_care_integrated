<?php

namespace App\Livewire\Settings\Inventory;

use App\Models\Consumable;
use App\Models\ConsumableBatch;
use App\Models\PharmacyStore;
use Livewire\Component;
use Livewire\WithPagination;

class ConsumableBatchManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Header Fields
    public $store_id;
    public $batch_number;

    // Repeater Items
    public $items = [];

    public $search = '';
    public $editingId = null;
    public $deletingId = null;

    protected $rules = [
        'store_id' => 'required|exists:pharmacy_stores,id',
        'batch_number' => 'required|string|max:255',
        'items' => 'required|array|min:1',
        'items.*.consumable_id' => 'required|exists:consumables,id',
        'items.*.quantity' => 'required|integer|min:0',
        'items.*.expiry_date' => 'required|date',
    ];

    public function mount()
    {
        $this->addItem();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function addItem()
    {
        $this->items[] = ['consumable_id' => '', 'quantity' => '', 'expiry_date' => ''];
    }

    public function removeItem($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            // Edit Mode: Update single record
            // We assume items[0] holds the data
            $batch = ConsumableBatch::find($this->editingId);
            $batch->update([
                'store_id' => $this->store_id,
                'batch_number' => $this->batch_number,
                'consumable_id' => $this->items[0]['consumable_id'],
                'quantity' => $this->items[0]['quantity'],
                'expiry_date' => $this->items[0]['expiry_date'],
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Batch updated successfully.']);
        } else {
            // Create Mode: Loop through items
            foreach ($this->items as $item) {
                ConsumableBatch::create([
                    'store_id' => $this->store_id,
                    'batch_number' => $this->batch_number,
                    'consumable_id' => $item['consumable_id'],
                    'quantity' => $item['quantity'],
                    'expiry_date' => $item['expiry_date'],
                ]);
            }
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Batches created successfully.']);
        }

        $this->cancelEdit();
        $this->dispatch('hide-batch-modal');
    }

    public function create()
    {
        $this->cancelEdit();
        $this->dispatch('show-batch-modal');
    }

    public function edit($id)
    {
        $batch = ConsumableBatch::findOrFail($id);
        $this->editingId = $id;
        $this->store_id = $batch->store_id;
        $this->batch_number = $batch->batch_number;
        
        // Populate single item for edit
        $this->items = [[
            'consumable_id' => $batch->consumable_id,
            'quantity' => $batch->quantity,
            'expiry_date' => $batch->expiry_date
        ]];
        
        $this->dispatch('show-batch-modal');
    }

    public function confirmDelete($id)
    {
        $this->deletingId = $id;
    }

    public function delete()
    {
        if ($this->deletingId) {
            ConsumableBatch::destroy($this->deletingId);
            $this->deletingId = null;
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Batch deleted successfully.']);
        }
    }

    public function cancelEdit()
    {
        $this->store_id = null;
        $this->batch_number = '';
        $this->items = [];
        $this->addItem(); // Reset to one empty item
        $this->editingId = null;
        $this->resetErrorBag();
    }

    public function render()
    {
        $batches = ConsumableBatch::with(['consumable', 'store'])
            ->where('batch_number', 'like', '%' . $this->search . '%')
            ->orWhereHas('consumable', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(5);

        $consumables = Consumable::orderBy('name')->get();
        $stores = PharmacyStore::orderBy('name')->get();

        return view('livewire.settings.inventory.consumable-batch-manager', [
            'batches' => $batches,
            'consumables' => $consumables,
            'stores' => $stores,
        ]);
    }
}
