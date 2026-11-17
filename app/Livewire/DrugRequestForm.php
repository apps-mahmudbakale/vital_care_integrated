<?php

namespace App\Livewire;

use App\Models\DrugRequest;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\PharmacyStore;
use App\Models\Patient;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class DrugRequestForm extends Component
{
    public $patient;
    public $rows = [];
    public $status = 'pending';

    public function mount(Patient $patient)
    {
        $this->patient = $patient;
        $this->addRow();
    }

    public function addRow()
    {
        $this->rows[] = [
            'id' => str()->random(10),
            'generic_id' => '',
            'drug_id' => '',
            'quantity' => 1,
            'dosage' => '',
            'frequency' => '',
            'duration' => '',
            'duration_unit' => 'days',
            'notes' => '',
            'store_id' => '',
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

    public function updateRowField($rowId, $field, $value)
    {
        $index = -1;
        foreach ($this->rows as $idx => $row) {
            if ($row['id'] === $rowId) {
                $index = $idx;
                break;
            }
        }

        if ($index !== -1) {
            $this->rows[$index][$field] = $value;
            
            // Special logic for generic selection clearing brand
            if ($field === 'generic_id') {
                $this->rows[$index]['drug_id'] = '';
                $this->dispatch('genericChanged', ['rowId' => $rowId]);
            }
        }
    }

    public function save()
    {
        $this->validate([
            'rows.*.generic_id' => 'required|exists:drug_generics,id',
            'rows.*.quantity' => 'required|integer|min:1',
            'rows.*.dosage' => 'required|string',
            'rows.*.frequency' => 'required|string',
            'rows.*.duration' => 'required|integer|min:1',
            'rows.*.duration_unit' => 'required|in:days,weeks,months',
        ], [
            'rows.*.generic_id.required' => 'Please select a drug.',
            'rows.*.quantity.required' => 'Quantity is required.',
            'rows.*.dosage.required' => 'Dosage is required.',
            'rows.*.frequency.required' => 'Frequency is required.',
            'rows.*.duration.required' => 'Duration is required.',
        ]);

        $serviceHandler = new \App\Services\ServiceRequestHandler();
        $billRef = str()->random(6);

        foreach ($this->rows as $row) {
            $generic = DrugGeneric::find($row['generic_id']);
            
            $drugRequest = DrugRequest::create([
                'patient_id' => $this->patient->id,
                'generic_id' => $row['generic_id'],
                'drug_id' => $row['drug_id'] ?: null,
                'quantity' => $row['quantity'],
                'dosage' => $row['dosage'],
                'frequency' => $row['frequency'],
                'duration' => $row['duration'],
                'duration_unit' => $row['duration_unit'],
                'notes' => $row['notes'],
                'store_id' => $row['store_id'] ?: null,
                'user_id' => Auth::id(),
                'bill_ref' => $billRef,
                'status' => 'pending',
            ]);

            // Create Billing Record using ServiceHandler
            $serviceHandler->handleServiceRequest(
                $generic->name, 
                $this->patient->id, 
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
                \App\Services\PharmacyAuditService::logPrescriptionCreated($drugRequest->id, $this->patient->id, $billRef);
            } catch (\Throwable $e) {
                \Log::warning('PharmacyAuditLog failed: ' . $e->getMessage());
            }
        }

        session()->flash('success', 'Drug requests submitted and billed successfully.');
        
        return redirect()->route('app.patients.show', $this->patient->id);
    }

    public function render()
    {
        $branchId = session('active_branch_id');

        $hasConfig = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', 'drug')->exists();

        if ($hasConfig) {
            $availableIds = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
                ->where('service_type', 'drug')->where('is_available', true)->pluck('service_id');
            $drugGenerics = DrugGeneric::with('category')->whereIn('id', $availableIds)->orderBy('name')->get();
        } else {
            $drugGenerics = DrugGeneric::with('category')->orderBy('name')->get();
        }

        return view('livewire.drug-request-form', [
            'drugGenerics'    => $drugGenerics,
            'drugs'           => Drug::with('generic')->where('is_active', true)->orderBy('name')->get(),
            'pharmacyStores'  => PharmacyStore::orderBy('name')->get(),
        ]);
    }
}
