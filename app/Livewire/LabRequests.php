<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\LabRequest;
use App\Services\ServiceRequestHandler;

class LabRequests extends Base
{
    use WithPagination;


    public $patientId;
    public $categoryId;
    public $startDate;
    public $endDate;
    public $status = 'pending';
    public $priority;
    public $perPage = 10;

    public $selectedRequestId;
    public $findings;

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
        $this->newRows[] = ['test_id' => '', 'priority' => 'Regular', 'request_note' => ''];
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
            'newRows.*.test_id' => 'required|exists:lab_tests,id',
            'newRows.*.priority' => 'required',
        ], [
            'newRequestPatientId.required' => 'Please select a patient.',
            'newRows.*.test_id.required' => 'Please select a test.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $queue = app(\App\Services\QueueService::class);
        $billRef = str()->random(6);

        foreach ($this->newRows as $row) {
            LabRequest::create([
                'patient_id' => $this->newRequestPatientId,
                'test_id' => $row['test_id'],
                'user_id' => auth()->id(),
                'request_ref' => $billRef,
                'request_note' => $row['request_note'] ?? null,
                'priority' => $row['priority'],
                'status' => 'Pending',
            ]);

            $test = \App\Models\LabTest::find($row['test_id']);
            $serviceHandler->handleServiceRequest(
                $test->name,
                $this->newRequestPatientId,
                'laboratory',
                $billRef,
                1
            );
        }

        $queue->queueServiceRequest(
            LabRequest::where('patient_id', $this->newRequestPatientId)
                ->where('request_ref', $billRef)
                ->latest('id')
                ->first(),
            'laboratory',
            'request_ref',
            auth()->user()
        );

        $this->newRows = [];
        $this->addNewRow();
        $this->newRequestPatientId = null;
        $this->dispatch('new-lab-request-saved');
    }

    public function checkPayment($requestId)
    {
        $request = LabRequest::find($requestId);
        if (!$request->isPaid()) {
            $this->dispatch('showPaymentRestrictedAlert');
            return;
        }

        if (!$request->isSpecimenReceived()) {
            $this->dispatch('showSpecimenRestrictedAlert');
            return;
        }

        $this->selectedRequestId = $requestId;
        $this->findings = $request->findings;
        $this->dispatch('openFindingsModal');
    }

    public function receiveSpecimen($requestId)
    {
        $lab = LabRequest::find($requestId);
        $serviceHandler = new ServiceRequestHandler();
        $service = "Laboratory:" . $lab->test->name;
        $paid = $serviceHandler->isBilled($lab->test_id, $service, $lab->request_ref);
        if (!$paid) {
            $this->dispatch('showPaymentRestrictedAlert');
            return;
        }
        $lab->update([
            'specimen_received_at' => now(),
            'status' => 'Processing'
        ]);

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Specimen received successfully. You can now add findings.'
        ]);
    }

    public function saveFindings()
    {
        $this->validate([
            'findings' => 'required|string'
        ]);

        $request = LabRequest::find($this->selectedRequestId);
        $request->update([
            'findings' => $this->findings,
            'status' => 'Processing'
        ]);

        $this->dispatch('findingsSaved');
        $this->dispatch('closeFindingsModal');
        $this->reset(['selectedRequestId', 'findings']);
    }

    public function updating($field)
    {
        if (in_array($field, ['status', 'priority', 'patientId', 'categoryId', 'startDate', 'endDate'])) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['patientId', 'categoryId', 'startDate', 'endDate', 'priority']);
        $this->dispatch('filtersReset');
    }

    public function render()
    {
        $patients = \App\Models\Patient::with('user')->get();
        $query = LabRequest::query()
            ->with(['patient.user', 'test', 'user', 'result'])
            ->when(auth()->user()->hasRole('patient'), function ($query) {
                $query->whereHas('patient', function ($q) {
                    $q->where('user_id', auth()->id());
                });
            })
            ->when($this->patientId, function ($query) {
                $query->where('patient_id', $this->patientId);
            })
            ->when($this->priority, function ($query) {
                $query->where('priority', $this->priority);
            })
            ->when($this->categoryId, function ($query) {
                $query->where('category_id', $this->categoryId);
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('created_at', [$this->startDate, $this->endDate]);
            });

        // Tab-based filtering
        if ($this->status === 'pending') {
            // Waiting for specimen collection
            $query->whereNull('specimen_received_at');
        } elseif ($this->status === 'received_specimen') {
            // Specimen received, no result entered yet
            $query->whereNotNull('specimen_received_at')
                  ->doesntHave('result');
        } elseif ($this->status === 'awaiting_approval') {
            // Result entered but not yet approved
            $query->whereHas('result', function ($q) {
                $q->where('is_approved', false);
            });
        } elseif ($this->status === 'approved') {
            // Result approved
            $query->whereHas('result', function ($q) {
                $q->where('is_approved', true);
            });
        }

        $labRequests = $query->latest()->paginate($this->perPage);

        $labTests = \App\Models\LabTest::orderBy('name')->get();

        return view('livewire.lab-requests', compact('labRequests', 'patients', 'labTests'));
    }
}
