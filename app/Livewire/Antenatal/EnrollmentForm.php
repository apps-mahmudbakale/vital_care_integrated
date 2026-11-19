<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\Patient;
use App\Services\AntenatalEnrollmentService;
use Livewire\Component;

class EnrollmentForm extends Component
{
    public ?int $enrollmentId = null;
    public $patientId = '';
    public string $patientSearch = '';
    public $patients = [];
    public $selectedPackageId = '';

    public $lmp;
    public $gravida;
    public $parity;
    public $currentPregnancy = '';
    public $alive;
    public $miscarriage;
    public $indication = '';
    public $startDate;

    public function mount(?int $enrollmentId = null): void
    {
        $this->enrollmentId = $enrollmentId;
        $this->startDate = now()->toDateString();

        if ($enrollmentId) {
            $enrollment = AntenatalEnrollment::findOrFail($enrollmentId);
            abort_unless(auth()->user()?->can('update-antenatal'), 403);

            $this->patientId = $enrollment->patient_id;
            $this->patientSearch = $enrollment->patient?->user?->FullName() ?? '';
            $this->selectedPackageId = $enrollment->antenatal_package_id;
            $this->lmp = $enrollment->lmp?->toDateString();
            $this->gravida = $enrollment->gravida;
            $this->parity = $enrollment->parity;
            $this->currentPregnancy = $enrollment->current_pregnancy ?? '';
            $this->alive = $enrollment->alive;
            $this->miscarriage = $enrollment->miscarriage;
            $this->indication = $enrollment->indication ?? '';
            $this->startDate = $enrollment->start_date?->toDateString();
        } else {
            abort_unless(auth()->user()?->can('create-antenatal'), 403);
        }
    }

    public function updatedPatientSearch(): void
    {
        $search = trim($this->patientSearch);

        $this->patients = strlen($search) < 2
            ? []
            : Patient::with('user')
                ->where('hospital_no', 'like', "%{$search}%")
                ->orWhereHas('user', function ($q) use ($search) {
                    $q->where('firstname', 'like', "%{$search}%")
                      ->orWhere('lastname', 'like', "%{$search}%");
                })
                ->limit(8)
                ->get();
    }

    public function selectPatient(int $patientId): void
    {
        $patient = Patient::with('user')->findOrFail($patientId);

        $this->patientId = $patient->id;
        $this->patientSearch = $patient->user?->FullName() . ' (' . $patient->hospital_no . ')';
        $this->patients = [];
    }

    public function save()
    {
        $rules = [
            'patientId' => [($this->enrollmentId ? 'nullable' : 'required'), 'exists:patients,id'],
            'selectedPackageId' => ['required', 'exists:antenatal_packages,id'],
            'startDate' => ['nullable', 'date'],
            'lmp' => ['nullable', 'date'],
            'gravida' => ['nullable', 'integer', 'min:0'],
            'parity' => ['nullable', 'integer', 'min:0'],
            'currentPregnancy' => ['nullable', 'string', 'max:20'],
            'alive' => ['nullable', 'integer', 'min:0'],
            'miscarriage' => ['nullable', 'integer', 'min:0'],
            'indication' => ['nullable', 'string'],
        ];

        $data = $this->validate($rules);

        $payload = [
            'patient_id' => $this->patientId,
            'antenatal_package_id' => $this->selectedPackageId,
            'start_date' => $this->startDate,
            'lmp' => $this->lmp,
            'gravida' => $this->gravida,
            'parity' => $this->parity,
            'current_pregnancy' => $this->currentPregnancy,
            'alive' => $this->alive,
            'miscarriage' => $this->miscarriage,
            'indication' => $this->indication,
        ];

        $service = app(AntenatalEnrollmentService::class);

        if ($this->enrollmentId) {
            $enrollment = AntenatalEnrollment::findOrFail($this->enrollmentId);
            $service->update($enrollment, $payload);
            $message = 'Antenatal enrollment updated.';
        } else {
            $enrollment = $service->create($payload);
            $message = 'Patient enrolled successfully.';
        }

        return redirect()->route('app.antenatal-enrollments.show', $enrollment)
            ->with('success', $message);
    }

    public function render()
    {
        return view('livewire.antenatal.enrollment-form', [
            'packages' => AntenatalPackage::where('status', true)->orderBy('name')->get(),
        ]);
    }
}
