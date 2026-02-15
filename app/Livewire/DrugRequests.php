<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\DrugRequest;
use App\Models\Patient;

class DrugRequests extends Base
{
    public $patientId;
    public $status;
    public $startDate;
    public $endDate;
    public $perPage = 10;
    public $selectedRequests = [];

    public function toggleAll($ref)
    {
        $ids = DrugRequest::where('bill_ref', $ref)->pluck('id')->toArray();
        if (count(array_intersect($ids, $this->selectedRequests)) == count($ids)) {
            $this->selectedRequests = array_diff($this->selectedRequests, $ids);
        } else {
            $this->selectedRequests = array_unique(array_merge($this->selectedRequests, $ids));
        }
    }

    public function updating($field)
    {
        if (in_array($field, ['status', 'startDate', 'endDate', 'patientId'])) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['patientId', 'status', 'startDate', 'endDate']);
        $this->dispatch('filtersReset');
    }

    public function render()
    {
        $patients = Patient::with('user')->get();
        
        $drugRequests = DrugRequest::query()
            ->with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->when(auth()->user()->hasRole('patient'), function ($query) {
                $query->whereHas('patient', function ($q) {
                    $q->where('user_id', auth()->id());
                });
            })
            ->when($this->patientId, function ($query) {
                $query->where('patient_id', $this->patientId);
            })
            ->when($this->status, function ($query) {
                $query->where('status', $this->status);
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('bill_ref')
            ->paginate($this->perPage);

        return view('livewire.drug-requests', compact('drugRequests', 'patients'));
    }
}
