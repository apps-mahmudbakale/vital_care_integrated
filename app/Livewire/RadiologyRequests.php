<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\RadiologyRequest;

class RadiologyRequests extends Base
{
    use WithPagination;

    public $patientId;
    public $status = 'pending';
    public $priority;
    public $perPage = 10;
    public $searchPatient = '';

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
            'status' => 'Processing' // Auto move to processing when findings added? Or keep?
        ]);

        $this->dispatch('findingsSaved');
        $this->dispatch('closeFindingsModal');
        $this->reset(['selectedRequestId', 'findings']);
    }

    public function updating($field)
    {
        if (in_array($field, ['status', 'priority', 'patientId'])) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->reset(['patientId', 'status', 'priority']);
        $this->dispatch('filtersReset');
    }

    public function render()
    {
        $patients = \App\Models\Patient::with('user')->get();
        $isRadiologist = auth()->user()->hasRole('radiologist');
        $radiologistProfile = $isRadiologist ? auth()->user()->radiologistProfile : null;

        $query = RadiologyRequest::query()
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
                $query->where('patient_id', $this->patientId);
            })
            ->when($this->priority, function ($query) {
                $query->where('priority', $this->priority);
            });

        // Filter by tab status
        if ($this->status === 'pending') {
            $query->whereNull('study_instance_uid');
        } elseif ($this->status === 'awaiting_result') {
            $query->whereNotNull('study_instance_uid')
                  ->where('status', '!=', 'Completed')
                  ->doesntHave('result');
        } elseif ($this->status === 'awaiting_approval') {
            $query->whereHas('result', function ($q) {
                $q->where('is_approved', false);
            });
        } elseif ($this->status === 'approved') {
            $query->whereHas('result', function ($q) {
                $q->where('is_approved', true);
            });
        }

        $radiologyRequests = $query->latest()->paginate($this->perPage);

        $radiologyTests = \App\Models\RadiologyTest::orderBy('name')->get();

        return view('livewire.radiology-requests', compact('radiologyRequests', 'patients', 'radiologyTests', 'isRadiologist'));
    }
}
