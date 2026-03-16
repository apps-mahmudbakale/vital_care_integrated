<?php

namespace App\Livewire\Procedures;

use App\Models\ProcedureOrder;
use App\Models\ProcedureConsent;
use Livewire\Component;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConsentForm extends Component
{
    public ProcedureOrder $procedureOrder;
    public $signed_by = '';
    public $relationship = 'Patient';
    public $signature; // Base64 signature data

    protected $rules = [
        'signed_by' => 'required|string|max:255',
        'relationship' => 'required|string|max:100',
        'signature' => 'required|string',
    ];

    public function mount(ProcedureOrder $procedureOrder)
    {
        $this->procedureOrder = $procedureOrder;
        
        // Auto-fill signed_by if relationship is Patient
        if ($this->relationship === 'Patient' && $this->procedureOrder->patient) {
            $this->signed_by = $this->procedureOrder->patient->user->FullName();
        }
    }

    public function updatedRelationship($value)
    {
        if ($value === 'Patient' && $this->procedureOrder->patient) {
            $this->signed_by = $this->procedureOrder->patient->user->FullName();
        } else {
            $this->signed_by = '';
        }
    }

    public function saveConsent()
    {
        $this->validate();

        // Handle signature saving
        try {
            $signatureData = $this->signature;
            $imageParts = explode(";base64,", $signatureData);
            $imageTypeAux = explode("image/", $imageParts[0]);
            $imageType = $imageTypeAux[1];
            $imageBase64 = base64_decode($imageParts[1]);
            
            $fileName = 'signatures/' . Str::uuid() . '.' . $imageType;
            Storage::disk('public')->put($fileName, $imageBase64);

            ProcedureConsent::create([
                'procedure_order_id' => $this->procedureOrder->id,
                'signed_by' => $this->signed_by,
                'relationship' => $this->relationship,
                'signature_path' => $fileName,
                'signed_at' => now(),
            ]);

            $this->reset(['signature', 'signed_by', 'relationship']);
            $this->procedureOrder->load('consents');
            session()->flash('success', 'Consent saved successfully.');
            
            // Re-mount to reset Patient name
            $this->mount($this->procedureOrder);
            
            // Dispatch event to clear the signature pad
            $this->dispatch('signature-saved');

        } catch (\Exception $e) {
            session()->flash('error', 'Error saving signature: ' . $e->getMessage());
        }
    }

    public function render()
    {
        $consents = $this->procedureOrder->consents()->latest()->get();
        return view('livewire.procedures.consent-form', compact('consents'));
    }
}
