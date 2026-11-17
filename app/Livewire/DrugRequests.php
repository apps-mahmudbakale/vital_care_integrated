<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\DrugRequest;
use App\Models\Patient;
use App\Models\DrugGeneric;
use App\Models\Drug;
use App\Models\PharmacyStore;

class DrugRequests extends Base
{
    public $patientId;
    public $status;
    public $startDate;
    public $endDate;
    public $perPage = 10;
    public $selectedRequests = [];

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
        $this->newRows[] = [
            'generic_id' => '',
            'quantity' => 1,
            'dosage' => '',
            'frequency' => '',
            'duration' => '',
            'duration_unit' => 'days',
            'notes' => '',
        ];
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
            'newRows.*.generic_id' => 'required|exists:drug_generics,id',
            'newRows.*.quantity' => 'required|integer|min:1',
            'newRows.*.dosage' => 'required|string',
            'newRows.*.frequency' => 'required|string',
            'newRows.*.duration' => 'required|integer|min:1',
            'newRows.*.duration_unit' => 'required|in:days,weeks,months',
        ], [
            'newRequestPatientId.required' => 'Please select a patient.',
            'newRows.*.generic_id.required' => 'Please select a drug.',
            'newRows.*.dosage.required' => 'Dosage is required.',
            'newRows.*.frequency.required' => 'Frequency is required.',
            'newRows.*.duration.required' => 'Duration is required.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $billRef = str()->random(6);

        foreach ($this->newRows as $row) {
            $generic = DrugGeneric::find($row['generic_id']);

            $drugRequest = DrugRequest::create([
                'patient_id' => $this->newRequestPatientId,
                'generic_id' => $row['generic_id'],
                'quantity' => $row['quantity'],
                'dosage' => $row['dosage'],
                'frequency' => $row['frequency'],
                'duration' => $row['duration'],
                'duration_unit' => $row['duration_unit'],
                'notes' => $row['notes'] ?? null,
                'user_id' => auth()->id(),
                'bill_ref' => $billRef,
                'status' => 'pending',
            ]);

            $serviceHandler->handleServiceRequest(
                $generic->name,
                $this->newRequestPatientId,
                'pharmacy',
                $billRef,
                $row['quantity']
            );

            app(\App\Services\QueueService::class)
                ->queueServiceRequest($drugRequest, 'pharmacy', 'bill_ref', auth()->user());

            // Notify pharmacy staff of new prescription
            $drugRequest->sendPharmacyNotification(\App\Notifications\PharmacyNotification::NEW_PRESCRIPTION);

            // Record audit log for prescription creation
            try {
                \App\Services\PharmacyAuditService::logPrescriptionCreated($drugRequest->id, $this->newRequestPatientId, $billRef);
            } catch (\Throwable $e) {
                \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
            }
        }

        $this->newRows = [];
        $this->addNewRow();
        $this->newRequestPatientId = null;
        $this->dispatch('new-drug-request-saved');
    }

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
        $drugGenerics = DrugGeneric::orderBy('name')->get();
        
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

        return view('livewire.drug-requests', compact('drugRequests', 'patients', 'drugGenerics'));
    }
}
