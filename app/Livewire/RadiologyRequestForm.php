<?php

namespace App\Livewire;

use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\Patient;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class RadiologyRequestForm extends Component
{
    public $patient;
    public $rows = [];
    public $status = 'Pending';
    public $redirectRoute = null; // Optional override redirect route

    public function mount(Patient $patient, $redirectRoute = null)
    {
        $this->patient = $patient;
        $this->redirectRoute = $redirectRoute;
        $this->addRow();
    }

    public function addRow()
    {
        $this->rows[] = [
            'radiology_test_id' => '',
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
            'rows.*.radiology_test_id' => 'required',
            'rows.*.priority' => 'required',
        ], [
            'rows.*.radiology_test_id.required' => 'Please select a test.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $queue = app(\App\Services\QueueService::class);
        $billRef = str()->random(6);
        $queueEntryId = null;

        foreach ($this->rows as $row) {
            $radiologyRequest = RadiologyRequest::create([
                'patient_id' => $this->patient->id,
                'radiology_test_id' => $row['radiology_test_id'],
                'user_id' => Auth::id(),
                'request_ref' => $billRef,
                'request_note' => $row['request_note'],
                'priority' => $row['priority'],
                'status' => $this->status,
            ]);

            // Create Billing Record using ServiceHandler
            $test = RadiologyTest::find($row['radiology_test_id']);
            $serviceHandler->handleServiceRequest(
                $test->name, 
                $this->patient->id, 
                'radiology',
                $billRef,
                1
            );

            $queueEntryId = $queueEntryId ?: $queue
                ->queueServiceRequest($radiologyRequest, 'radiology', 'request_ref', Auth::user())
                ->id;
        }

        if ($queueEntryId) {
            RadiologyRequest::where('request_ref', $billRef)->update(['queue_entry_id' => $queueEntryId]);
        }

        session()->flash('success', 'Radiology tests requested and billed successfully.');
        
        $route = $this->redirectRoute ?? 'app.patients.show';
        if ($this->redirectRoute === 'app.radiology-requests.index') {
            return redirect()->route('app.radiology-requests.index');
        }
        return redirect()->route('app.patients.show', $this->patient->id);
    }

    public function render()
    {
        $branchId = session('active_branch_id');

        // Check if this branch has any service availability configured
        $hasAvailabilityConfig = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', 'radiology_test')
            ->exists();

        if ($hasAvailabilityConfig) {
            $availableIds = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
                ->where('service_type', 'radiology_test')
                ->where('is_available', true)
                ->pluck('service_id');

            $radiologyTests = RadiologyTest::whereIn('id', $availableIds)->orderBy('name')->get();
        } else {
            $radiologyTests = RadiologyTest::orderBy('name')->get();
        }

        return view('livewire.radiology-request-form', compact('radiologyTests'));
    }
}
