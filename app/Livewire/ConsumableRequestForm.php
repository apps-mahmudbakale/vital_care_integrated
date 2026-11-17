<?php

namespace App\Livewire;

use App\Models\Consumable;
use App\Models\ConsumableRequest;
use App\Models\Patient;
use Livewire\Component;

class ConsumableRequestForm extends Component
{
    public $patientId;
    public $consumable_id;
    public $quantity = 1;
    public $notes;
    public $rows = []; // For multiple items

    public function mount($patientId)
    {
        $this->patientId = $patientId;
        $this->addRow();
    }

    public function addRow()
    {
        $this->rows[] = [
            'consumable_id' => '',
            'quantity' => 1,
            'notes' => ''
        ];
    }

    public function removeRow($index)
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function save()
    {
        $this->validate([
            'rows.*.consumable_id' => 'required|exists:consumables,id',
            'rows.*.quantity' => 'required|integer|min:1',
        ]);

        $billRef = 'CONS-' . strtoupper(uniqid());
        $firstRequest = null;

        foreach ($this->rows as $row) {
            $consumableRequest = ConsumableRequest::create([
                'patient_id' => $this->patientId,
                'consumable_id' => $row['consumable_id'],
                'quantity' => $row['quantity'],
                'notes' => $row['notes'],
                'bill_ref' => $billRef,
                'user_id' => auth()->id(),
                'status' => 'pending',
            ]);

            $firstRequest = $firstRequest ?: $consumableRequest;
        }

        if ($firstRequest) {
            $queueEntry = app(\App\Services\QueueService::class)
                ->queueServiceRequest($firstRequest, 'consumables', 'bill_ref', auth()->user());

            ConsumableRequest::where('bill_ref', $billRef)
                ->update(['queue_entry_id' => $queueEntry->id]);
        }

        $this->reset('rows');
        $this->addRow();
        $this->dispatch('request-created');
        session()->flash('success', 'Consumable request(s) submitted successfully.');
    }

    public function render()
    {
        $branchId = session('active_branch_id');

        $hasConfig = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', 'consumable')->exists();

        if ($hasConfig) {
            $availableIds = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
                ->where('service_type', 'consumable')->where('is_available', true)->pluck('service_id');
            $consumables = Consumable::whereIn('id', $availableIds)->where('is_active', true)->orderBy('name')->get();
        } else {
            $consumables = Consumable::where('is_active', true)->orderBy('name')->get();
        }

        return view('livewire.consumable-request-form', compact('consumables'));
    }
}
