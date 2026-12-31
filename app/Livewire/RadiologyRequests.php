<?php

namespace App\Livewire;

use App\Models\RadiologyRequest;
use Illuminate\Database\Eloquent\Builder;

class RadiologyRequests extends DataTable
{
    public const STATUSES = ['pending', 'awaiting_result', 'awaiting_approval', 'approved'];

    public function setStatus(string $status): void
    {
        if (in_array($status, self::STATUSES, true) && $this->status !== $status) {
            $this->status = $status;
            $this->resetPage();
            $this->dispatch('radiology-status-changed');
        }
    }

    public $patientId;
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
        $this->newRows[] = ['radiology_test_id' => '', 'priority' => 'Regular', 'request_note' => ''];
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
            'newRows.*.radiology_test_id' => 'required|exists:radiology_tests,id',
            'newRows.*.priority' => 'required',
        ], [
            'newRequestPatientId.required' => 'Please select a patient.',
            'newRows.*.radiology_test_id.required' => 'Please select a test.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $billRef = str()->random(6);

        foreach ($this->newRows as $row) {
            RadiologyRequest::create([
                'patient_id' => $this->newRequestPatientId,
                'radiology_test_id' => $row['radiology_test_id'],
                'user_id' => auth()->id(),
                'request_ref' => $billRef,
                'request_note' => $row['request_note'] ?? null,
                'priority' => $row['priority'],
                'status' => 'Pending',
            ]);

            $test = \App\Models\RadiologyTest::find($row['radiology_test_id']);
            $serviceHandler->handleServiceRequest(
                $test->name,
                $this->newRequestPatientId,
                'radiology',
                $billRef,
                1
            );
        }

        app(\App\Services\QueueService::class)->queueServiceRequest(
            RadiologyRequest::where('patient_id', $this->newRequestPatientId)
                ->where('request_ref', $billRef)
                ->latest('id')
                ->first(),
            'radiology',
            'request_ref',
            auth()->user()
        );

        $this->newRows = [];
        $this->addNewRow();
        $this->newRequestPatientId = null;
        $this->dispatch('new-radiology-request-saved');
    }

    public function checkPayment($requestId)
    {
        $request = RadiologyRequest::find($requestId);
        if ($request->isPaid()) {
            $this->selectedRequestId = $requestId;
            $this->findings = $request->findings;
            $this->dispatch('openFindingsModal');
        } else {
            $this->dispatch('showPaymentRestrictedAlert');
        }
    }

    public function saveFindings()
    {
        $this->validate([
            'findings' => 'required|string'
        ]);

        $request = RadiologyRequest::find($this->selectedRequestId);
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

        if (in_array($property, ['patientId', 'priority'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['patientId', 'priority', 'search']);
        $this->status = 'pending';
        $this->resetPage();
        $this->dispatch('filtersReset');
        $this->dispatch('radiology-status-changed');
    }

    protected function query(): Builder
    {
        $isRadiologist = auth()->user()->hasRole('radiologist');
        $radiologistProfile = $isRadiologist ? auth()->user()->radiologistProfile : null;

        return RadiologyRequest::query()
            ->with(['patient.user', 'test', 'user', 'result'])
            ->when(auth()->user()->hasRole('patient'), function ($query) {
                $query->whereHas('patient', function ($q) {
                    $q->where('user_id', auth()->id());
                });
            })
            ->when($isRadiologist && $radiologistProfile, function ($query) use ($radiologistProfile) {
                // Radiologist sees only requests assigned to them (via result) or pending (not yet assigned)
                $query->where(function ($q) use ($radiologistProfile) {
                    $q->whereHas('result', function ($r) use ($radiologistProfile) {
                        $r->where('radiologist_profile_id', $radiologistProfile->id);
                    })->orWhereNull('study_instance_uid'); // pending = not yet assigned
                });
            })
            ->when($this->patientId, function ($query) {
                $query->where('radiology_requests.patient_id', $this->patientId);
            })
            ->when($this->priority, function ($query) {
                $query->where('radiology_requests.priority', $this->priority);
            })
            ->when($this->status === 'pending', function ($query) {
                $query->whereNull('radiology_requests.study_instance_uid');
            })
            ->when($this->status === 'awaiting_result', function ($query) {
                $query->whereNotNull('radiology_requests.study_instance_uid')
                      ->where('radiology_requests.status', '!=', 'Completed')
                      ->whereDoesntHave('result', function ($r) {
                          $r->where('is_rejected', false);
                      });
            })
            ->when($this->status === 'awaiting_approval', function ($query) {
                $query->whereHas('result', function ($q) {
                    $q->where('is_approved', false)
                      ->where('is_rejected', false);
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
                ->select('radiology_requests.*')
                ->leftJoin('patients', 'patients.id', '=', 'radiology_requests.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('radiology_requests.id', $dir),
            'test_name' => $query
                ->select('radiology_requests.*')
                ->leftJoin('radiology_tests', 'radiology_tests.id', '=', 'radiology_requests.radiology_test_id')
                ->orderBy('radiology_tests.name', $dir)
                ->orderBy('radiology_requests.id', $dir),
            default => parent::applySort($query),
        };
    }

    public function render()
    {
        return view('livewire.radiology-requests', [
            'radiologyRequests' => $this->rows(),
            'patients'          => \App\Models\Patient::with('user')->get(),
            'radiologyTests'    => \App\Models\RadiologyTest::orderBy('name')->get(),
            'isRadiologist'     => auth()->user()->hasRole('radiologist'),
        ]);
    }
}
