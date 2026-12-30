<?php

namespace App\Livewire;

use App\Models\LabRequest;
use App\Services\ServiceRequestHandler;
use Illuminate\Database\Eloquent\Builder;

class LabRequests extends DataTable
{
    public const STATUSES = ['pending', 'received_specimen', 'awaiting_approval', 'approved'];

    public function setStatus(string $status): void
    {
        if (in_array($status, self::STATUSES, true) && $this->status !== $status) {
            $this->status = $status;
            $this->resetPage();
            $this->dispatch('lab-status-changed');
        }
    }

    public $patientId;
    public $categoryId;
    public $startDate;
    public $endDate;
    public $status = 'pending';
    public $priority;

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

    public function updated($property): void
    {
        parent::updated($property);

        if (in_array($property, ['patientId', 'categoryId', 'startDate', 'endDate', 'priority'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['patientId', 'categoryId', 'startDate', 'endDate', 'priority', 'search']);
        $this->dispatch('filtersReset');
    }

    protected function query(): Builder
    {
        return LabRequest::query()
            ->with(['patient.user', 'test', 'user', 'result'])
            ->when(auth()->user()->hasRole('patient'), function ($query) {
                $query->whereHas('patient', function ($q) {
                    $q->where('user_id', auth()->id());
                });
            })
            ->when($this->patientId, function ($query) {
                $query->where('lab_requests.patient_id', $this->patientId);
            })
            ->when($this->priority, function ($query) {
                $query->where('lab_requests.priority', $this->priority);
            })
            ->when($this->categoryId, function ($query) {
                $query->where('lab_requests.category_id', $this->categoryId);
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('lab_requests.created_at', [$this->startDate, $this->endDate]);
            })
            ->when($this->status === 'pending', function ($query) {
                $query->whereNull('lab_requests.specimen_received_at');
            })
            ->when($this->status === 'received_specimen', function ($query) {
                $query->whereNotNull('lab_requests.specimen_received_at')
                      ->doesntHave('result');
            })
            ->when($this->status === 'awaiting_approval', function ($query) {
                $query->whereHas('result', function ($q) {
                    $q->where('is_approved', false);
                });
            })
            ->when($this->status === 'approved', function ($query) {
                $query->whereHas('result', function ($q) {
                    $q->where('is_approved', true);
                });
            });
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
            })->orWhereHas('test', function ($tq) {
                $tq->where('name', 'like', "%{$this->search}%");
            });
        });
    }

    protected function searchableColumns(): array
    {
        return [];
    }

    protected function allowedSortColumns(): array
    {
        return ['created_at', 'priority', 'patient_name', 'test_name'];
    }

    protected function applySort(Builder $query): void
    {
        $dir = $this->sortDirection;

        match ($this->sortBy) {
            'patient_name' => $query
                ->select('lab_requests.*')
                ->leftJoin('patients', 'patients.id', '=', 'lab_requests.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('lab_requests.id', $dir),
            'test_name' => $query
                ->select('lab_requests.*')
                ->leftJoin('lab_tests', 'lab_tests.id', '=', 'lab_requests.test_id')
                ->orderBy('lab_tests.name', $dir)
                ->orderBy('lab_requests.id', $dir),
            default => parent::applySort($query),
        };
    }

    public function render()
    {
        return view('livewire.lab-requests', [
            'labRequests' => $this->rows(),
            'patients'    => \App\Models\Patient::with('user')->get(),
            'labTests'    => \App\Models\LabTest::orderBy('name')->get(),
        ]);
    }
}
