<?php

namespace App\Livewire;

use App\Models\ConsumableRequest;
use Illuminate\Database\Eloquent\Builder;

class ConsumableRequests extends DataTable
{
    public $patientId = '';
    public $status = '';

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
            $consumableRequest = ConsumableRequest::create([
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

            ConsumableRequest::where('bill_ref', $billRef)
                ->update(['queue_entry_id' => $queueEntry->id]);
        }

        $this->newRows = [];
        $this->addNewRow();
        $this->newRequestPatientId = null;
        $this->dispatch('new-request-saved');
    }

    public function updated($property): void
    {
        parent::updated($property);

        if (in_array($property, ['status', 'patientId'], true)) {
            $this->resetPage();
        }
    }

    protected function query(): Builder
    {
        return ConsumableRequest::with(['patient.user', 'consumable', 'user', 'store'])
            ->when($this->status !== '', fn (Builder $q) => $q->where('consumable_requests.status', $this->status))
            ->when($this->patientId !== '', fn (Builder $q) => $q->where('consumable_requests.patient_id', $this->patientId));
    }

    protected function applySearch(Builder $query): void
    {
        if (! $this->search) {
            return;
        }

        $query->where(function ($q) {
            $q->whereHas('patient.user', function ($uq) {
                $uq->where('firstname', 'like', "%{$this->search}%")
                    ->orWhere('lastname', 'like', "%{$this->search}%");
            })->orWhereHas('patient', function ($pq) {
                $pq->where('hospital_no', 'like', "%{$this->search}%");
            })->orWhereHas('consumable', function ($cq) {
                $cq->where('name', 'like', "%{$this->search}%");
            })->orWhere('consumable_requests.bill_ref', 'like', "%{$this->search}%");
        });
    }

    protected function searchableColumns(): array
    {
        return [];
    }

    protected function allowedSortColumns(): array
    {
        return ['created_at', 'patient_name', 'consumable_name', 'requested_by'];
    }

    protected function applySort(Builder $query): void
    {
        $dir = $this->sortDirection;

        match ($this->sortBy) {
            'patient_name' => $query
                ->select('consumable_requests.*')
                ->leftJoin('patients', 'patients.id', '=', 'consumable_requests.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('consumable_requests.id', $dir),
            'consumable_name' => $query
                ->select('consumable_requests.*')
                ->leftJoin('consumables', 'consumables.id', '=', 'consumable_requests.consumable_id')
                ->orderBy('consumables.name', $dir)
                ->orderBy('consumable_requests.id', $dir),
            'requested_by' => $query
                ->select('consumable_requests.*')
                ->leftJoin('users', 'users.id', '=', 'consumable_requests.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('consumable_requests.id', $dir),
            default => parent::applySort($query),
        };
    }

    public function render()
    {
        return view('livewire.consumable-requests', [
            'requests'    => $this->rows(),
            'patients'    => \App\Models\Patient::with('user')->get(),
            'consumables' => \App\Models\Consumable::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
