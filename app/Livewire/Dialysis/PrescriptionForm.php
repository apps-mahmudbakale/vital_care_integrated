<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisPrescription;
use App\Models\DialysisSession;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PrescriptionForm extends Component
{
    public DialysisSession $dialysisSession;

    public string $dialyzer_make = 'Nipro';
    public $dialyzer_model = '';
    public $base_sodium_level = 140;
    public $base_bicarb_level = 35;
    public $bfr = '';
    public $dfr = '';
    public $dialysate_bath = '';
    public $weight = '';
    public $duration = '';
    public $primary_access = '';
    public $needle_gauge = '';
    public $heparin_bolus = '';
    public $heparin_maint = '';
    public $heparin_stop_time = '';
    public string $auto_flow = '1.5x';
    public $uf_profiling = '';
    public $sodium_variation_system = '';
    public $justification = '';

    /** Fields persisted as-is (camelCase keys map to snake_case columns). */
    private const FIELDS = [
        'dialyzer_make', 'dialyzer_model', 'base_sodium_level', 'base_bicarb_level',
        'bfr', 'dfr', 'dialysate_bath', 'weight', 'duration', 'primary_access',
        'needle_gauge', 'heparin_bolus', 'heparin_maint', 'heparin_stop_time',
        'auto_flow', 'uf_profiling', 'sodium_variation_system', 'justification',
    ];

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->loadPrescription();
    }

    private function loadPrescription(): void
    {
        $prescription = $this->dialysisSession->prescription;

        if (!$prescription) {
            return;
        }

        foreach (self::FIELDS as $field) {
            $this->{$field} = $prescription->{$field};
        }
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $validated = $this->validate([
            'dialyzer_make' => ['nullable', 'string', 'max:255'],
            'dialyzer_model' => ['nullable', 'string', 'max:255'],
            'base_sodium_level' => ['nullable', 'numeric', 'min:0'],
            'base_bicarb_level' => ['nullable', 'numeric', 'min:0'],
            'bfr' => ['nullable', 'string', 'max:50'],
            'dfr' => ['nullable', 'string', 'max:50'],
            'dialysate_bath' => ['nullable', 'string', 'max:50'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'duration' => ['nullable', 'string', 'max:50'],
            'primary_access' => ['nullable', Rule::in(['cvc', 'avf', 'avg', 'pdc'])],
            'needle_gauge' => ['nullable', 'string', 'max:50'],
            'heparin_bolus' => ['nullable', 'string', 'max:50'],
            'heparin_maint' => ['nullable', 'string', 'max:50'],
            'heparin_stop_time' => ['nullable', 'string', 'max:50'],
            'auto_flow' => ['nullable', 'string', 'max:50'],
            'uf_profiling' => ['nullable', 'string', 'max:50'],
            'sodium_variation_system' => ['nullable', 'string', 'max:50'],
            'justification' => ['nullable', 'string'],
        ]);

        $attributes = [];
        foreach (self::FIELDS as $field) {
            $attributes[$field] = $validated[$field] !== '' ? $validated[$field] : null;
        }

        $this->dialysisSession->prescription()->updateOrCreate(
            ['dialysis_session_id' => $this->dialysisSession->id],
            $attributes + [
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
            ]
        );

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Prescription saved.']);
    }

    public function render()
    {
        return view('livewire.dialysis.prescription-form');
    }
}
