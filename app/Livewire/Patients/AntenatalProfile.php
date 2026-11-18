<?php

namespace App\Livewire\Patients;

use App\Models\Patient;
use App\Models\AntenatalPackage;
use App\Models\AntenatalEnrollment;
use App\Models\Billing;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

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

        DB::transaction(function () use ($package, &$enrollment) {
            // Deactivate existing enrollments
            AntenatalEnrollment::where('user_id', $this->patient->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $billRef = 'ANC-' . time();

            // Create new enrollment
            $enrollment = AntenatalEnrollment::create([
                'user_id' => $this->patient->id,
                'antenatal_package_id' => $package->id,
                'bill_ref' => $billRef,
                'lmp' => $this->lmp,
                'gravida' => $this->gravida,
                'parity' => $this->parity,
                'current_pregnancy' => $this->current_pregnancy,
                'alive' => $this->alive,
                'miscarriage' => $this->miscarriage,
                'indication' => $this->indication,
                'start_date' => now(),
                'is_active' => true,
            ]);

            // Charge the package (no tariff row for packages yet, so self-pay price)
            Billing::create([
                'service'         => 'Antenatal Package: ' . $package->name,
                'service_id'      => $package->id,
                'user_id'         => $this->patient->id,
                'quantity'        => 1,
                'amount'          => $package->price,
                'gross_amount'    => $package->price,
                'payable_amount'  => $package->price,
                'co_pay_snapshot' => 100,
                'bill_ref'        => $billRef,
                'payer_id'        => $this->patient->id,
                'status'          => Billing::STATUS_UNPAID,
                'branch_id'       => $this->patient->branch_id ?? session('active_branch_id'),
            ]);

            return $enrollment;
        });

        $this->showEnrollmentModal = false;
        $this->reset(['selectedPackageId', 'lmp', 'gravida', 'parity', 'current_pregnancy', 'alive', 'miscarriage', 'indication']);
        return redirect()->route('app.antenatal-enrollments.show', $enrollment->id)->with('success', 'Patient enrolled in ' . $package->name . ' successfully.');
    }

    public function getUsageDataProperty()
    {
        $activeEnrollment = $this->patient->activeAntenatalEnrollment;
        if (!$activeEnrollment) return [];

        $items = $activeEnrollment->package->items;
        $usage = [];

        foreach ($items as $item) {
            $category = $this->getCategoryFromModel($item->itemable_type);
            
            $usageCount = Billing::where('user_id', $this->patient->id)
                ->where('service_id', $item->itemable_id)
                ->where('service', 'like', $category . ':%')
                ->where('created_at', '>=', $activeEnrollment->start_date)
                ->count();

            $usage[] = [
                'name' => $item->itemable->name,
                'type' => $category,
                'limit' => $item->limit,
                'used' => $usageCount,
                'remaining' => $item->limit ? max(0, $item->limit - $usageCount) : 'Unlimited'
            ];
        }

        return $usage;
    }

    private function getCategoryFromModel($modelClass)
    {
        return match($modelClass) {
            \App\Models\LabTest::class => 'laboratory',
            \App\Models\RadiologyTest::class => 'radiology',
            \App\Models\Procedure::class => 'procedures',
            \App\Models\Drug::class => 'pharmacy',
            default => 'other',
        };
    }

    public function render()
    {
        $packages = AntenatalPackage::where('status', true)->get();
        $activeEnrollment = $this->patient->activeAntenatalEnrollment;
        
        $packagePaid = false;
        if ($activeEnrollment && $activeEnrollment->bill_ref) {
            $packagePaid = app(\App\Services\Billing\BillingService::class)
                ->isSettled($activeEnrollment->bill_ref);
        }

        return view('livewire.patients.antenatal-profile', [
            'packages' => $packages,
            'activeEnrollment' => $activeEnrollment,
            'packagePaid' => $packagePaid,
            'usageData' => $this->usageData
        ]);
    }
}
