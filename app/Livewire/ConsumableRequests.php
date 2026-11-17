<?php

namespace App\Livewire;

use App\Models\ConsumableRequest;
use Livewire\Component;
use Livewire\WithPagination;

class ConsumableRequests extends Component
{
    use WithPagination;

    public $search = '';
    public $status = '';
    public $patientId = '';

    // New request modal state
    public $newRequestPatientId = null;
    public $newRows = [];

    public function mount()
    {
        $this->addNewRow();
    }

    public function setNewRequestPatient($patientId)
    {
        $this->newRequestPatientId = $patientId ?: null;
    }

    public function addNewRow()
    {
        $this->newRows[] = ['consumable_id' => '', 'quantity' => 1, 'notes' => ''];
    }

    public function removeNewRow($index)
    {
        if (count($this->newRows) > 1) {
            unset($this->newRows[$index]);
            $this->newRows = array_values($this->newRows);
        }
    }

    public function submitNewRequest()
    {
        $this->validate([
            'newRequestPatientId' => 'required|exists:patients,id',
            'newRows.*.consumable_id' => 'required|exists:consumables,id',
            'newRows.*.quantity' => 'required|integer|min:1',
        ], [
            'newRequestPatientId.required' => 'Please select a patient.',
            'newRows.*.consumable_id.required' => 'Please select a consumable.',
        ]);

        $billRef = 'CONS-' . strtoupper(str()->random(6));

        // One store wait per bill: the first row is queued, the rest share it
        $firstRequest = null;

        foreach ($this->newRows as $row) {
            $consumableRequest = \App\Models\ConsumableRequest::create([
                'patient_id' => $this->newRequestPatientId,
                'consumable_id' => $row['consumable_id'],
                'quantity' => $row['quantity'],
                'notes' => $row['notes'] ?? null,
                'bill_ref' => $billRef,
                'user_id' => auth()->id(),
                'status' => 'pending',
            ]);

            $firstRequest = $firstRequest ?: $consumableRequest;
        }

        if ($firstRequest) {
            $queueEntry = app(\App\Services\QueueService::class)
                ->queueServiceRequest($firstRequest, 'consumables', 'bill_ref', auth()->user());

            \App\Models\ConsumableRequest::where('bill_ref', $billRef)
                ->update(['queue_entry_id' => $queueEntry->id]);
        }

        $this->newRows = [];
        $this->addNewRow();
        $this->newRequestPatientId = null;
        $this->dispatch('new-request-saved');
    }

    public function render()
    {
        $patients = \App\Models\Patient::with('user')->get();
        $consumables = \App\Models\Consumable::where('is_active', true)->orderBy('name')->get();

        $requests = ConsumableRequest::with(['patient.user', 'consumable', 'user', 'store'])
            ->when($this->search, function($q) {
                $q->whereHas('patient.user', function($sq) {
                    $sq->where('firstname', 'like', '%' . $this->search . '%')
                       ->orWhere('lastname', 'like', '%' . $this->search . '%');
                })->orWhereHas('consumable', function($sq) {
                    $sq->where('name', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->status, function($q) {
                $q->where('status', $this->status);
            })
            ->when($this->patientId, function($q) {
                $q->where('patient_id', $this->patientId);
            })
            ->latest()
            ->paginate(20);

        return view('livewire.consumable-requests', compact('requests', 'patients', 'consumables'));
    }
}
