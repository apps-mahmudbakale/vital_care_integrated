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
    public $patient_id;
    public $rows = [];
    public $status = 'Pending';
    public $redirectRoute = null;
    public $allowPatientSelection = false;
    public $useAjaxTests = false;

    public function mount(Patient $patient = null, $redirectRoute = null, $allowPatientSelection = false, $useAjaxTests = false)
    {
        if ($patient) {
            $this->patient = $patient;
            $this->patient_id = $patient->id;
        }
        $this->redirectRoute = $redirectRoute;
        $this->allowPatientSelection = $allowPatientSelection;
        $this->useAjaxTests = $useAjaxTests;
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

    public function updatedPatientId($value)
    {
        if ($value) {
            $this->patient = Patient::find($value);
        }
    }

    public function save()
    {
        $this->validate([
            'patient_id' => 'required|exists:patients,id',
            'rows.*.test_id' => 'required',
            'rows.*.priority' => 'required',
        ], [
            'patient_id.required' => 'Please select a patient.',
            'rows.*.test_id.required' => 'Please select a test.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $billRef = str()->random(6);

        foreach ($this->rows as $row) {
            LabRequest::create([
                'patient_id' => $this->patient_id,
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
                $this->patient_id, 
                'laboratory',
                $billRef,
                1
            );
        }

        session()->flash('success', 'Lab tests requested and billed successfully.');

        if ($this->redirectRoute === 'app.lab-requests.index') {
            return redirect()->route('app.lab-requests.index');
        }
        return redirect()->route('app.patients.show', $this->patient_id);
    }

    public function render()
    {
        $branchId = session('active_branch_id');
        $labTests = [];

        // Only load tests if not using AJAX
        if (!$this->useAjaxTests) {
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
        }

        return view('livewire.lab-request-form', compact('labTests'));
    }
}

