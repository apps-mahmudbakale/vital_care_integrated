<?php

namespace App\Livewire\Patients;

use App\Models\Patient;
use App\Models\AntenatalPackage;
use App\Models\AntenatalEnrollment;
use App\Services\AntenatalEnrollmentService;
use Livewire\Component;

class AntenatalProfile extends Component
{
    public Patient $patient;
    public $patientId;
    public $selectedPackageId = '';
    public $showEnrollmentModal = false;
    
    public $lmp;
    public $gravida;
    public $parity;
    public $current_pregnancy;
    public $alive;
    public $miscarriage;
    public $indication;

    public function mount($patientId)
    {
        $this->patientId = $patientId;
        $this->patient = Patient::findOrFail($patientId);
    }

    public function enroll()
    {
        $this->validate([
            'selectedPackageId' => 'required|exists:antenatal_packages,id',
            'lmp' => 'nullable|date',
            'gravida' => 'nullable|integer|min:0',
            'parity' => 'nullable|integer|min:0',
            'current_pregnancy' => 'nullable|string',
            'alive' => 'nullable|integer|min:0',
            'miscarriage' => 'nullable|integer|min:0',
            'indication' => 'nullable|string',
        ]);

        $package = AntenatalPackage::findOrFail($this->selectedPackageId);

        $enrollment = app(AntenatalEnrollmentService::class)->create([
            'patient_id' => $this->patient->id,
            'antenatal_package_id' => $package->id,
            'lmp' => $this->lmp,
            'gravida' => $this->gravida,
            'parity' => $this->parity,
            'current_pregnancy' => $this->current_pregnancy,
            'alive' => $this->alive,
            'miscarriage' => $this->miscarriage,
            'indication' => $this->indication,
        ]);

        $this->showEnrollmentModal = false;
        $this->reset(['selectedPackageId', 'lmp', 'gravida', 'parity', 'current_pregnancy', 'alive', 'miscarriage', 'indication']);
        return redirect()->route('app.antenatal-enrollments.show', $enrollment->id)->with('success', 'Patient enrolled in ' . $package->name . ' successfully.');
    }

    public function getUsageDataProperty()
    {
        $activeEnrollment = $this->patient->activeAntenatalEnrollment;

        return $activeEnrollment
            ? app(AntenatalEnrollmentService::class)->usageData($activeEnrollment)
            : [];
    }

    public function render()
    {
        $packages = AntenatalPackage::where('status', true)->get();
        $activeEnrollment = $this->patient->activeAntenatalEnrollment;
        
        $packagePaid = $activeEnrollment
            ? app(\App\Services\AntenatalService::class)->packageIsPaid($activeEnrollment)
            : false;

        return view('livewire.patients.antenatal-profile', [
            'packages' => $packages,
            'activeEnrollment' => $activeEnrollment,
            'packagePaid' => $packagePaid,
            'usageData' => $this->usageData
        ]);
    }
}
