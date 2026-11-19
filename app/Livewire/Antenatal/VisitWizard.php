<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\ICD10;
use App\Models\LabTest;
use App\Models\RadiologyTest;
use App\Models\VitalReference;
use App\Services\AntenatalServicePointService;
use App\Services\ChartingService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VisitWizard extends Component
{
    public AntenatalEnrollment $enrollment;
    public ?AntenatalVisit $visit = null;

    public int $currentStep = 1;
    public int $totalSteps = 5;

    public $visit_date;
    public $weight_kg;
    public $systolic;
    public $diastolic;
    public $pulse;
    public $temperature;
    public $fundal_height_cm;
    public $fetal_heart_rate;
    public $presentation = '';
    public $lie = '';
    public $engagement = '';
    public $complaint = '';
    public $assessment = '';
    public $plan = '';
    public $follow_up_date;

    /** @var array<int|string, mixed> */
    public array $vitalsData = [];
    /** @var array<int, array<string, mixed>> */
    public array $diagnoses = [];
    /** @var array<int, array<string, mixed>> */
    public array $investigations = [];
    /** @var array<int, array<string, mixed>> */
    public array $prescriptions = [];

    public $lab_location_id;
    public $radiology_location_id;
    public $pharmacy_location_id;

    public string $icdSearch = '';
    public string $labSearch = '';
    public string $radiologySearch = '';
    public string $drugSearch = '';

    public function mount(AntenatalEnrollment $enrollment, ...$params): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);

        $this->enrollment = $enrollment;

        // Optional visit must not be type-hinted: Livewire would inject a blank
        // Eloquent model when the parameter is omitted.
        $visit = $params[0] ?? null;
        if ($visit && !$visit instanceof AntenatalVisit) {
            $visit = AntenatalVisit::findOrFail($visit);
        }

        if ($visit) {
            abort_unless($visit->antenatal_enrollment_id === $enrollment->id, 404);
            abort_unless(auth()->user()?->can('update-antenatal'), 403);
            $this->visit = $visit;
            $this->hydrateFromVisit($visit);
        } else {
            abort_unless($enrollment->is_active, 403, 'This antenatal episode is closed.');
            abort_unless(auth()->user()?->can('create-antenatal'), 403);
            $this->visit_date = now()->format('Y-m-d\TH:i');
        }

        $defaults = app(AntenatalServicePointService::class)->allFor($enrollment->branch_id);
        $this->lab_location_id ??= $defaults['laboratory'] ?? null;
        $this->radiology_location_id ??= $defaults['radiology'] ?? null;
        $this->pharmacy_location_id ??= $defaults['pharmacy'] ?? null;

        $this->addDiagnosis();
        $this->addInvestigation();
        $this->addPrescription();
    }

    private function hydrateFromVisit(AntenatalVisit $visit): void
    {
        $this->visit_date = $visit->visit_date?->format('Y-m-d\TH:i');
        $this->weight_kg = $visit->weight_kg;
        $this->systolic = $visit->systolic;
        $this->diastolic = $visit->diastolic;
        $this->pulse = $visit->pulse;
        $this->temperature = $visit->temperature;
        $this->fundal_height_cm = $visit->fundal_height_cm;
        $this->fetal_heart_rate = $visit->fetal_heart_rate;
        $this->presentation = $visit->presentation ?? '';
        $this->lie = $visit->lie ?? '';
        $this->engagement = $visit->engagement ?? '';
        $this->complaint = $visit->complaint ?? '';
        $this->assessment = $visit->assessment ?? '';
        $this->plan = $visit->plan ?? '';
        $this->follow_up_date = $visit->follow_up_date?->toDateString();

        $locations = $visit->fulfilment_locations ?? [];
        $this->lab_location_id = $locations['laboratory'] ?? null;
        $this->radiology_location_id = $locations['radiology'] ?? null;
        $this->pharmacy_location_id = $locations['pharmacy'] ?? null;
    }

    public function addDiagnosis(): void
    {
        $this->diagnoses[] = ['icd_10_id' => '', 'status' => 'provisional', 'notes' => ''];
    }

    public function removeDiagnosis(int $index): void
    {
        unset($this->diagnoses[$index]);
        $this->diagnoses = array_values($this->diagnoses);
    }

    public function addInvestigation(): void
    {
        $this->investigations[] = ['id' => '', 'type' => 'lab', 'priority' => 'Regular', 'status' => 'Pending', 'notes' => ''];
    }

    public function removeInvestigation(int $index): void
    {
        unset($this->investigations[$index]);
        $this->investigations = array_values($this->investigations);
    }

    public function addPrescription(): void
    {
        $this->prescriptions[] = [
            'drug_id' => '',
            'generic_name' => '',
            'store_id' => '',
            'dosage' => '',
            'frequency' => '',
            'duration' => '',
            'duration_unit' => '',
            'notes' => '',
        ];
    }

    public function removePrescription(int $index): void
    {
        unset($this->prescriptions[$index]);
        $this->prescriptions = array_values($this->prescriptions);
    }

    public function nextStep(): void
    {
        $this->pruneEmptyRows();

        if (!$this->validateStep($this->currentStep)) {
            return;
        }

        $this->currentStep = min($this->totalSteps, $this->currentStep + 1);
    }

    public function previousStep(): void
    {
        $this->currentStep = max(1, $this->currentStep - 1);
    }

    public function goToStep(int $step): void
    {
        $step = max(1, min($this->totalSteps, $step));

        while ($this->currentStep < $step) {
            $this->nextStep();
        }

        $this->currentStep = $step;
    }

    public function saveDraft()
    {
        if (!$this->validateStep(1) || !$this->validateStep(2)) {
            return;
        }

        $visit = $this->visit ?? $this->enrollment->visits()->create($this->visitAttributes() + [
            'patient_id' => $this->enrollment->patient_id,
            'status' => AntenatalVisit::STATUS_DRAFT,
        ]);

        if ($this->visit) {
            $visit->update($this->visitAttributes());
        }

        return redirect()->route('app.antenatal-enrollments.visits.edit', ['visit' => $visit])
            ->with('success', 'Visit draft saved.');
    }

    public function saveAndComplete()
    {
        abort_unless($this->enrollment->is_active, 403, 'This antenatal episode is closed.');
        abort_unless(auth()->user()?->can($this->visit ? 'update-antenatal' : 'create-antenatal'), 403);

        $this->pruneEmptyRows();

        for ($step = 1; $step <= $this->totalSteps; $step++) {
            if (!$this->validateStep($step)) {
                return;
            }
        }

        $visit = $this->visit ?? $this->enrollment->visits()->create($this->visitAttributes() + [
            'patient_id' => $this->enrollment->patient_id,
            'status' => AntenatalVisit::STATUS_DRAFT,
        ]);

        app(ChartingService::class)->store(
            $visit,
            $this->chartPayload(),
            $this->enrollment,
            $this->enrollment->bill_ref
        );

        return redirect()->route('app.antenatal-enrollments.visits.show', ['visit' => $visit])
            ->with('success', 'Visit charted successfully.');
    }

    private function pruneEmptyRows(): void
    {
        $this->diagnoses = array_values(array_filter(
            $this->diagnoses,
            fn (array $row) => filled($row['icd_10_id'] ?? null)
        ));

        $this->investigations = array_values(array_filter(
            $this->investigations,
            fn (array $row) => filled($row['id'] ?? null)
        ));

        $this->prescriptions = array_values(array_filter(
            $this->prescriptions,
            fn (array $row) => filled($row['drug_id'] ?? null) || filled($row['generic_name'] ?? null)
        ));
    }

    /** @return array<string, mixed> */
    private function stepRules(int $step): array
    {
        return match ($step) {
            1 => [
                'visit_date' => ['required', 'date'],
                'weight_kg' => ['nullable', 'numeric', 'min:0'],
                'systolic' => ['nullable', 'integer', 'min:0'],
                'diastolic' => ['nullable', 'integer', 'min:0'],
                'pulse' => ['nullable', 'integer', 'min:0'],
                'temperature' => ['nullable', 'numeric', 'min:0'],
            ],
            2 => [
                'fundal_height_cm' => ['nullable', 'numeric', 'min:0'],
                'fetal_heart_rate' => ['nullable', 'integer', 'min:0'],
                'presentation' => ['nullable', 'string', 'max:50'],
                'lie' => ['nullable', 'string', 'max:50'],
                'engagement' => ['nullable', 'string', 'max:50'],
            ],
            3 => [
                'complaint' => ['required', 'string'],
                'assessment' => ['nullable', 'string'],
                'plan' => ['nullable', 'string'],
                'follow_up_date' => ['nullable', 'date'],
            ],
            4 => [
                'vitalsData' => ['nullable', 'array'],
                'vitalsData.*' => ['nullable', 'numeric'],
                'diagnoses' => ['nullable', 'array'],
                'diagnoses.*.icd_10_id' => ['required', 'exists:icd10s,id'],
                'diagnoses.*.status' => ['required', 'in:provisional,final'],
                'diagnoses.*.notes' => ['nullable', 'string'],
            ],
            5 => [
                'investigations' => ['nullable', 'array'],
                'investigations.*.id' => ['required'],
                'investigations.*.type' => ['required', 'in:lab,radiology'],
                'investigations.*.priority' => ['nullable', 'string', 'max:50'],
                'investigations.*.status' => ['nullable', 'string', 'max:50'],
                'investigations.*.notes' => ['nullable', 'string'],
                'prescriptions' => ['nullable', 'array'],
                'prescriptions.*' => [function ($attribute, $value, $fail) {
                    if (empty($value['drug_id']) && empty($value['generic_name'])) {
                        $fail('Select a drug or generic.');
                    }
                }],
                'prescriptions.*.drug_id' => ['nullable', 'exists:drugs,id'],
                'prescriptions.*.generic_name' => ['nullable', 'exists:drug_generics,id'],
                'prescriptions.*.dosage' => ['nullable', 'string', 'max:100'],
                'prescriptions.*.frequency' => ['nullable', 'string', 'max:100'],
                'prescriptions.*.duration' => ['nullable', 'string', 'max:50'],
                'prescriptions.*.duration_unit' => ['nullable', 'string', 'max:50'],
                'prescriptions.*.notes' => ['nullable', 'string'],
                'lab_location_id' => $this->servicePointRule(),
                'radiology_location_id' => $this->servicePointRule(),
                'pharmacy_location_id' => $this->servicePointRule(),
            ],
            default => [],
        };
    }

    /** @return array<int, mixed> */
    private function servicePointRule(): array
    {
        return ['nullable', 'string', function ($attribute, $value, $fail) {
            if ($value && !app(AntenatalServicePointService::class)->isValid($value)) {
                $fail('Select a valid branch or clinic.');
            }
        }];
    }

    /** Validate one wizard step and expose its errors under step-scoped keys. */
    private function validateStep(int $step): bool
    {
        try {
            $this->validate($this->stepRules($step));

            return true;
        } catch (ValidationException $exception) {
            $errors = collect($exception->errors())
                ->mapWithKeys(fn ($messages, $field) => ['step' . $step . '.' . $field => $messages])
                ->all();

            $this->setErrorBag($errors);
            $this->currentStep = $step;

            return false;
        }
    }

    /** @return array<string, mixed> */
    private function visitAttributes(): array
    {
        return [
            'visit_date' => $this->visit_date ?: now(),
            'weight_kg' => $this->weight_kg,
            'systolic' => $this->systolic,
            'diastolic' => $this->diastolic,
            'pulse' => $this->pulse,
            'temperature' => $this->temperature,
            'fundal_height_cm' => $this->fundal_height_cm,
            'fetal_heart_rate' => $this->fetal_heart_rate,
            'presentation' => $this->presentation,
            'lie' => $this->lie,
            'engagement' => $this->engagement,
            'complaint' => $this->complaint,
            'assessment' => $this->assessment,
            'plan' => $this->plan,
            'follow_up_date' => $this->follow_up_date,
            'fulfilment_locations' => [
                'laboratory' => $this->lab_location_id ?: null,
                'radiology' => $this->radiology_location_id ?: null,
                'pharmacy' => $this->pharmacy_location_id ?: null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function chartPayload(): array
    {
        return [
            'presenting_complaint' => $this->complaint,
            'treatment_plan' => $this->plan,
            'complaint' => $this->complaint,
            'assessment' => $this->assessment,
            'plan' => $this->plan,
            'vitalsData' => $this->vitalsData,
            'diagnoses' => $this->diagnoses,
            'investigations' => $this->investigations,
            'prescriptions' => $this->prescriptions,
            'lab_location_id' => $this->lab_location_id,
            'radiology_location_id' => $this->radiology_location_id,
            'pharmacy_location_id' => $this->pharmacy_location_id,
        ];
    }

    public function render()
    {
        return view('livewire.antenatal.visit-wizard', [
            'icdOptions' => ICD10::query()
                ->when($this->icdSearch !== '', fn ($q) => $q
                    ->where('name', 'like', "%{$this->icdSearch}%")
                    ->orWhere('number', 'like', "%{$this->icdSearch}%"))
                ->orderBy('number')->limit(100)->get(),
            'labOptions' => LabTest::query()
                ->when($this->labSearch !== '', fn ($q) => $q->where('name', 'like', "%{$this->labSearch}%"))
                ->orderBy('name')->limit(100)->get(),
            'radiologyOptions' => RadiologyTest::query()
                ->when($this->radiologySearch !== '', fn ($q) => $q->where('name', 'like', "%{$this->radiologySearch}%"))
                ->orderBy('name')->limit(100)->get(),
            'drugOptions' => Drug::query()
                ->when($this->drugSearch !== '', fn ($q) => $q->where('name', 'like', "%{$this->drugSearch}%"))
                ->orderBy('name')->limit(100)->get(),
            'genericOptions' => DrugGeneric::query()
                ->when($this->drugSearch !== '', fn ($q) => $q->where('name', 'like', "%{$this->drugSearch}%"))
                ->orderBy('name')->limit(100)->get(),
            'vitalReferences' => VitalReference::orderBy('name')->get(),
            'locations' => app(AntenatalServicePointService::class)->options(),
        ]);
    }
}
