<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisSession;
use App\Models\DialysisTreatmentInfo;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TreatmentInfo extends Component
{
    public DialysisSession $dialysisSession;
    public string $type = 'pre';

    public $weight = '';
    public $systolic = '';
    public $diastolic = '';
    public $pulse = '';
    public $temperature = '';
    public $respiration = '';
    public $complaints = '';
    public bool $access_check_performed = false;
    public bool $patent = false;
    public bool $blood_drawn = false;
    public $last_post_weight = '';
    public $goal = '';
    public $bolus = '';
    public $clotting_time = '';
    public $actual_ktv = '';

    private const FIELDS = [
        'weight', 'systolic', 'diastolic', 'pulse', 'temperature', 'respiration',
        'complaints', 'access_check_performed', 'patent', 'blood_drawn',
        'last_post_weight', 'goal', 'bolus', 'clotting_time', 'actual_ktv',
    ];

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->loadInfo();
    }

    public function switchType(string $type): void
    {
        if (!array_key_exists($type, DialysisTreatmentInfo::TYPES)) {
            return;
        }

        $this->type = $type;
        $this->resetErrorBag();
        $this->loadInfo();
    }

    private function loadInfo(): void
    {
        $info = $this->dialysisSession->treatmentInfos()
            ->where('type', $this->type)
            ->first();

        foreach (self::FIELDS as $field) {
            $this->{$field} = $info?->{$field} ?? ($field === 'complaints' ? '' : (is_bool($this->{$field}) ? false : ''));
        }
    }

    public function save(): void
    {
        $this->authorize('update-dialysis');

        $validated = $this->validate([
            'type' => ['required', Rule::in(array_keys(DialysisTreatmentInfo::TYPES))],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'systolic' => ['nullable', 'numeric', 'min:0'],
            'diastolic' => ['nullable', 'numeric', 'min:0'],
            'pulse' => ['nullable', 'numeric', 'min:0'],
            'temperature' => ['nullable', 'numeric'],
            'respiration' => ['nullable', 'numeric', 'min:0'],
            'complaints' => ['nullable', 'string'],
            'access_check_performed' => ['boolean'],
            'patent' => ['boolean'],
            'blood_drawn' => ['boolean'],
            'last_post_weight' => ['nullable', 'numeric', 'min:0'],
            'goal' => ['nullable', 'string', 'max:100'],
            'bolus' => ['nullable', 'string', 'max:100'],
            'clotting_time' => ['nullable', 'string', 'max:100'],
            'actual_ktv' => ['nullable', 'string', 'max:100'],
        ]);

        $attributes = [];
        foreach (self::FIELDS as $field) {
            $value = $validated[$field];
            $attributes[$field] = is_string($value) && $value === '' ? null : $value;
        }

        $this->dialysisSession->treatmentInfos()->updateOrCreate(
            ['dialysis_session_id' => $this->dialysisSession->id, 'type' => $this->type],
            $attributes + [
                'branch_id' => $this->dialysisSession->branch_id,
                'user_id' => auth()->id(),
            ]
        );

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => ucfirst($this->type) . '-treatment information saved.',
        ]);
    }

    public function render()
    {
        $existing = $this->dialysisSession->treatmentInfos()->get()->keyBy('type');

        return view('livewire.dialysis.treatment-info', [
            'types' => DialysisTreatmentInfo::TYPES,
            'existing' => $existing,
        ]);
    }
}
