<?php

namespace App\Livewire;

use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\Patient;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class LabRequestForm extends Component
{
    public $patient;
    public $rows = [];
    public $status = 'Pending';
    public $redirectRoute = null;

    public function mount(Patient $patient, $redirectRoute = null)
    {
        $this->patient = $patient;
        $this->redirectRoute = $redirectRoute;
        $this->addRow();
    }

    public function addRow()
    {
        $this->rows[] = [
            'test_id' => '',
            'priority' => 'Regular',
            'request_note' => '',
        ];
        $this->dispatch('rowAdded');
    }

    public function removeRow($index)
    {
        if (count($this->rows) > 1) {
            unset($this->rows[$index]);
            $this->rows = array_values($this->rows);
        }
    }

    public function save()
    {
        $this->validate([
            'rows.*.test_id' => 'required',
            'rows.*.priority' => 'required',
        ], [
            'rows.*.test_id.required' => 'Please select a test.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $queue = app(\App\Services\QueueService::class);
        $billRef = str()->random(6);
        $queueEntryId = null;

        foreach ($this->rows as $row) {
            $labRequest = LabRequest::create([
                'patient_id' => $this->patient->id,
                'test_id' => $row['test_id'],
                'user_id' => Auth::id(),
                'request_note' => $row['request_note'],
                'request_ref' => $billRef,
                'priority' => $row['priority'],
                'status' => $this->status,
            ]);

            // Create Billing Record using ServiceHandler
            $test = LabTest::find($row['test_id']);
            $serviceHandler->handleServiceRequest(
                $test->name, 
                $this->patient->id, 
                'laboratory',
                $billRef,
                1
            );

            $queueEntryId = $queueEntryId ?: $queue
                ->queueServiceRequest($labRequest, 'laboratory', 'request_ref', Auth::user())
                ->id;
        }

        if ($queueEntryId) {
            LabRequest::where('request_ref', $billRef)->update(['queue_entry_id' => $queueEntryId]);
        }

        session()->flash('success', 'Lab tests requested and billed successfully.');

        if ($this->redirectRoute === 'app.lab-requests.index') {
            return redirect()->route('app.lab-requests.index');
        }
        return redirect()->route('app.patients.show', $this->patient->id);
    }

    public function render()
    {
        $branchId = session('active_branch_id');

        // Check if this branch has any service availability configured
        $hasAvailabilityConfig = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', 'lab_test')
            ->exists();

        if ($hasAvailabilityConfig) {
            $availableIds = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
                ->where('service_type', 'lab_test')
                ->where('is_available', true)
                ->pluck('service_id');

            $labTests = LabTest::whereIn('id', $availableIds)->orderBy('name')->get();
        } else {
            $labTests = LabTest::orderBy('name')->get();
        }

        return view('livewire.lab-request-form', compact('labTests'));
    }
}
