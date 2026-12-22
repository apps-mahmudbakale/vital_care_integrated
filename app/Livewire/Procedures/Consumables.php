<?php

namespace App\Livewire\Procedures;

use App\Models\ProcedureOrder;
use App\Models\Consumable;
use App\Models\ConsumableRequest;
use App\Models\PharmacyStore;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Consumables extends Component
{
    public ProcedureOrder $procedureOrder;
    public $search = '';
    public $selectedConsumableId = '';
    public $quantity = 1;
    public $selectedStoreId = '';
    public $notes = '';

    protected $rules = [
        'selectedConsumableId' => 'required|exists:consumables,id',
        'quantity' => 'required|integer|min:1',
        'selectedStoreId' => 'required|exists:pharmacy_stores,id',
    ];

    public function mount(ProcedureOrder $procedureOrder)
    {
        $this->procedureOrder = $procedureOrder;
        // Default to first active store if available
        $defaultStore = PharmacyStore::first();
        if ($defaultStore) {
            $this->selectedStoreId = $defaultStore->id;
        }
    }

    public function selectConsumable($id, $name)
    {
        $this->selectedConsumableId = $id;
        $this->search = $name;
    }

    public function addRequest()
    {
        $this->validate();

        ConsumableRequest::create([
            'patient_id' => $this->procedureOrder->patient_id,
            'procedure_order_id' => $this->procedureOrder->id,
            'consumable_id' => $this->selectedConsumableId,
            'quantity' => $this->quantity,
            'status' => 'pending',
            'user_id' => Auth::id(),
            'store_id' => $this->selectedStoreId,
            'check_in_id' => $this->procedureOrder->check_in_id,
            'notes' => $this->notes,
        ]);

        $this->reset(['selectedConsumableId', 'quantity', 'notes', 'search']);
        $this->procedureOrder->load('consumableRequests');
        session()->flash('success', 'Consumable request created successfully.');
    }

    public function deleteRequest($requestId)
    {
        $request = ConsumableRequest::where('procedure_order_id', $this->procedureOrder->id)
            ->whereIn('status', ['pending', 'packaged'])
            ->findOrFail($requestId);

        $request->update(['status' => 'cancelled']);
        $this->procedureOrder->load('consumableRequests');
        session()->flash('success', 'Consumable request cancelled.');
    }

    public function render()
    {
        $consumables = [];
        if (strlen($this->search) >= 2 && !$this->selectedConsumableId) {
            $consumables = Consumable::where('name', 'like', '%' . $this->search . '%')
                ->where('is_active', true)
                ->limit(10)
                ->get();
        }

        $stores = PharmacyStore::all();
        $requests = $this->procedureOrder->consumableRequests()->with(['consumable', 'user', 'store'])->latest()->get();

        return view('livewire.procedures.consumables', [
            'consumables' => $consumables,
            'stores' => $stores,
            'requests' => $requests,
        ]);
    }
}
