<?php

namespace App\Livewire\Settings\Hmo;

use App\Models\HmoPlan;
use App\Models\HmoServicePrice;
use App\Models\LabTest;
use App\Models\RadiologyTest;
use App\Models\Procedure;
use App\Models\Drug;
use Livewire\Component;

class HmoPricingManager extends Component
{
    public $plans;
    public $selectedPlanId;
    public $serviceType = 'laboratory'; // Default
    public $services = [];
    public $prices = []; // [service_id => price]

    public function mount()
    {
        $this->plans = HmoPlan::all();
    }

    public function updatedSelectedPlanId()
    {
        $this->loadServices();
    }

    public function updatedServiceType()
    {
        $this->loadServices();
    }

    public function loadServices()
    {
        if (!$this->selectedPlanId) return;

        switch ($this->serviceType) {
            case 'laboratory':
                $this->services = LabTest::all();
                $modelClass = LabTest::class;
                break;
            case 'radiology':
                $this->services = RadiologyTest::all();
                $modelClass = RadiologyTest::class;
                break;
            case 'procedure':
                $this->services = Procedure::all();
                $modelClass = Procedure::class;
                break;
            case 'pharmacy':
                $this->services = Drug::all();
                $modelClass = Drug::class;
                break;
            default:
                $this->services = [];
                return;
        }

        // Load existing custom prices
        $customPrices = HmoServicePrice::where('hmo_plan_id', $this->selectedPlanId)
            ->where('service_type', $modelClass)
            ->get()
            ->pluck('price', 'service_id');

        $this->prices = [];
        foreach ($this->services as $service) {
            $this->prices[$service->id] = $customPrices[$service->id] ?? '';
        }
    }

    public function savePrices()
    {
        if (!$this->selectedPlanId) return;

        switch ($this->serviceType) {
            case 'laboratory': $modelClass = LabTest::class; break;
            case 'radiology': $modelClass = RadiologyTest::class; break;
            case 'procedure': $modelClass = Procedure::class; break;
            case 'pharmacy': $modelClass = Drug::class; break;
        }

        foreach ($this->prices as $serviceId => $price) {
            if ($price !== '' && $price !== null) {
                HmoServicePrice::updateOrCreate(
                    [
                        'hmo_plan_id' => $this->selectedPlanId,
                        'service_id' => $serviceId,
                        'service_type' => $modelClass,
                    ],
                    ['price' => $price]
                );
            } else {
                // If price is cleared, delete the custom price entry
                HmoServicePrice::where([
                    'hmo_plan_id' => $this->selectedPlanId,
                    'service_id' => $serviceId,
                    'service_type' => $modelClass,
                ])->delete();
            }
        }

        session()->flash('success', 'Custom prices updated successfully.');
    }

    public function render()
    {
        return view('livewire.settings.hmo.hmo-pricing-manager');
    }
}
