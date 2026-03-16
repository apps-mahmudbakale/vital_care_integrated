<?php

namespace App\Livewire\Settings\Hmo;

use App\Models\HmoGroup;
use App\Models\HmoPlan;
use App\Models\HmoServicePrice;
use App\Models\LabTest;
use App\Models\RadiologyTest;
use App\Models\Procedure;
use App\Models\Drug;
use App\Models\Consumable;
use App\Models\Dialysis;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class HmoGroupPlanManager extends Component
{
    use WithFileUploads, WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Group search/pagination
    public $groupSearch = '';
    public $groupPerPage = 10;

    // Plan search/pagination
    public $planSearch = '';
    public $planPerPage = 10;

    public $selectedGroupId;
    public $selectedGroupName = '';

    // Group form
    public $groupName, $groupPhone, $groupEmail, $groupAddress;
    public $isEditingGroup = false;
    public $editingGroupId;

    // Plan form
    public $planName, $planEnrollment, $planSignup, $planMax, $planIsInsurance = false, $planLogo;
    public $isEditingPlan = false;
    public $selectedPlanId;

    // Pricing Modal logic
    public $currentPricingPlanId;
    public $currentPricingPlanName;
    public $activePricingTab = 'laboratory';
    public $pricingData = []; // [category => [service_id => price]]
    public $categoryServices = []; // [category => collection]
    public $csvFile;

    // Add Service form
    public $serviceCategory = 'laboratory';
    public $selectedServiceId;
    public $availableServices = [];
    public $newServiceName, $newServicePrice, $newServiceCode;

    public function prepareAddService()
    {
        $this->serviceCategory = 'laboratory';
        $this->loadAvailableServices();
        $this->reset(['selectedServiceId', 'newServiceName', 'newServicePrice', 'newServiceCode']);
        $this->dispatch('show-service-modal');
    }

    public function updatedServiceCategory()
    {
        $this->loadAvailableServices();
        $this->reset(['selectedServiceId', 'newServiceName', 'newServicePrice', 'newServiceCode']);
    }

    public function updatedSelectedServiceId($id)
    {
        if (!$id) {
            $this->reset(['newServiceName', 'newServicePrice', 'newServiceCode']);
            return;
        }

        $model = match($this->serviceCategory) {
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
            default => null
        };

        if ($model) {
            $service = $model::find($id);
            if ($service) {
                $this->newServiceName = $service->name;
                $this->newServicePrice = $service->price ?? $service->selling_price ?? 0;
                $this->newServiceCode = $service->code ?? $service->item_code ?? '';
            }
        }
    }

    protected function loadAvailableServices()
    {
        $model = match($this->serviceCategory) {
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
            default => null
        };

        $this->availableServices = $model ? $model::orderBy('name')->get() : [];
    }

    public function saveService()
    {
        $this->validate([
            'serviceCategory' => 'required',
            'selectedServiceId' => 'required',
            'newServicePrice' => 'required|numeric|min:0',
        ]);

        $modelClass = match($this->serviceCategory) {
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
            default => null
        };

        if ($modelClass && $this->selectedPlanId) {
            HmoServicePrice::updateOrCreate(
                [
                    'hmo_plan_id'  => $this->selectedPlanId,
                    'service_id'   => $this->selectedServiceId,
                    'service_type' => $modelClass,
                ],
                ['price' => $this->newServicePrice]
            );

            $this->reset(['selectedServiceId', 'newServiceName', 'newServicePrice', 'newServiceCode']);
            $this->dispatch('hide-service-modal');
            $this->loadAllPricingData();
            
            $this->dispatch('notify', [
                'type' => 'success',
                'message' => 'Service mapping saved for this plan.'
            ]);
        }
    }

    public function updatingGroupSearch()
    {
        $this->resetPage('groupsPage');
    }

    public function updatingPlanSearch()
    {
        $this->resetPage('plansPage');
    }

    public function updatingGroupPerPage()
    {
        $this->resetPage('groupsPage');
    }

    public function updatingPlanPerPage()
    {
        $this->resetPage('plansPage');
    }

    public function saveGroup()
    {
        $this->validate();

        $data = [
            'name'    => $this->groupName,
            'phone'   => $this->groupPhone,
            'email'   => $this->groupEmail,
            'address' => $this->groupAddress,
        ];

        if ($this->isEditingGroup) {
            HmoGroup::find($this->editingGroupId)->update($data);
        } else {
            HmoGroup::create($data);
        }

        $this->resetGroupForm();
        $this->dispatch('hide-group-modal');
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'HMO Group saved successfully.'
        ]);
    }

    public function createGroup()
    {
        $this->resetGroupForm();
        $this->dispatch('show-group-modal');
    }

    public function editGroup($id)
    {
        $group = HmoGroup::find($id);
        $this->editingGroupId = $id;
        $this->groupName    = $group->name;
        $this->groupPhone   = $group->phone;
        $this->groupEmail   = $group->email;
        $this->groupAddress = $group->address;
        $this->isEditingGroup = true;
        $this->dispatch('show-group-modal');
    }

    public function resetGroupForm()
    {
        $this->groupName    = '';
        $this->groupPhone   = '';
        $this->groupEmail   = '';
        $this->groupAddress = '';
        $this->editingGroupId = null;
        $this->isEditingGroup = false;
    }

    public function selectGroup($id, $name)
    {
        $this->selectedGroupId   = $id;
        $this->selectedGroupName = $name;
        $this->planSearch = '';
        $this->resetPage('plansPage');
        $this->resetPlanForm();
    }

    public function clearGroupSelection()
    {
        $this->selectedGroupId   = null;
        $this->selectedGroupName = '';
    }

    public function savePlan()
    {
        $this->validate([
            'planName' => 'required|string|max:255',
            'planEnrollment' => 'nullable|numeric',
            'planSignup' => 'nullable|numeric',
            'planMax' => 'nullable|integer',
        ]);

        $data = [
            'name'              => $this->planName,
            'hmo_id'            => $this->selectedGroupId,
            'enrollment_amount' => $this->planEnrollment ?: 0,
            'signup_amount'     => $this->planSignup ?: 0,
            'max_no'            => $this->planMax,
            'is_insurance'      => $this->planIsInsurance,
        ];

        if ($this->planLogo) {
            $data['logo'] = $this->planLogo->store('hmo_logos', 'public');
        }

        if ($this->isEditingPlan) {
            HmoPlan::where('id', $this->selectedPlanId)->update($data);
        } else {
            HmoPlan::create($data);
        }

        $this->resetPlanForm();
        $this->dispatch('hide-plan-modal');
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Plan saved successfully.'
        ]);
    }

    public function createPlan()
    {
        $this->resetPlanForm();
        $this->dispatch('show-plan-modal');
    }

    public function editPlan($id)
    {
        $plan = HmoPlan::find($id);
        $this->selectedPlanId    = $id;
        $this->planName          = $plan->name;
        $this->planEnrollment    = $plan->enrollment_amount;
        $this->planSignup        = $plan->signup_amount;
        $this->planMax           = $plan->max_no;
        $this->planIsInsurance   = (bool) $plan->is_insurance;
        $this->isEditingPlan     = true;
        // Logic for logo preview could go here if needed
        $this->dispatch('show-plan-modal');
    }

    public function resetPlanForm()
    {
        $this->reset(['planName', 'planEnrollment', 'planSignup', 'planMax', 'planIsInsurance', 'planLogo', 'selectedPlanId', 'isEditingPlan']);
    }

    public function deleteGroup($id)
    {
        HmoGroup::find($id)->delete();
        if ($this->selectedGroupId == $id) {
            $this->clearGroupSelection();
        }
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'HMO Group deleted.'
        ]);
    }

    public function deletePlan($id)
    {
        HmoPlan::find($id)->delete();
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Plan deleted.'
        ]);
    }

    // === Pricing Modal Logic ===

    public function openPricingModal($planId)
    {
        $plan = HmoPlan::find($planId);
        $this->currentPricingPlanId = $planId;
        $this->currentPricingPlanName = $plan->name;
        
        $this->loadAllPricingData();
        $this->dispatch('show-pricing-modal');
    }

    public function setPricingTab($tab)
    {
        $this->activePricingTab = $tab;
    }

    protected function loadAllPricingData()
    {
        $categories = [
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
        ];

        $this->pricingData = [];
        $this->categoryServices = [];

        foreach ($categories as $key => $model) {
            $services = $model::orderBy('name')->get();
            $this->categoryServices[$key] = $services;

            $customPrices = HmoServicePrice::where('hmo_plan_id', $this->currentPricingPlanId)
                ->where('service_type', $model)
                ->get()
                ->pluck('price', 'service_id');

            foreach ($services as $service) {
                $this->pricingData[$key][$service->id] = $customPrices[$service->id] ?? '';
            }
        }
    }

    public function savePricing()
    {
        $categories = [
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
        ];

        foreach ($categories as $key => $model) {
            if (!isset($this->pricingData[$key])) continue;

            foreach ($this->pricingData[$key] as $serviceId => $price) {
                if ($price !== '' && $price !== null) {
                    HmoServicePrice::updateOrCreate(
                        [
                            'hmo_plan_id'  => $this->currentPricingPlanId,
                            'service_id'   => $serviceId,
                            'service_type' => $model,
                        ],
                        ['price' => $price]
                    );
                } else {
                    HmoServicePrice::where([
                        'hmo_plan_id'  => $this->currentPricingPlanId,
                        'service_id'   => $serviceId,
                        'service_type' => $model,
                    ])->delete();
                }
            }
        }

        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Pricing updated successfully for all categories.'
        ]);
        $this->dispatch('hide-pricing-modal');
    }

    // === Bulk Import/Export Logic ===

    public function exportAllTemplate($planId)
    {
        $plan = HmoPlan::find($planId);
        $categories = [
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
        ];

        $filename = "hmo_bulk_pricing_{$plan->name}.csv";
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($categories, $planId) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Category', 'Service ID', 'Service Name', 'Default Price', 'Custom Price']);

            foreach ($categories as $key => $model) {
                $services = $model::orderBy('name')->get();
                $customPrices = HmoServicePrice::where('hmo_plan_id', $planId)
                    ->where('service_type', $model)
                    ->get()
                    ->pluck('price', 'service_id');

                foreach ($services as $service) {
                    fputcsv($file, [
                        $key,
                        $service->id,
                        $service->name,
                        $service->price ?? $service->selling_price ?? 0,
                        $customPrices[$service->id] ?? ''
                    ]);
                }
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importPrices($planId)
    {
        $this->validate([
            'csvFile' => 'required|mimes:csv,txt|max:2048',
        ]);

        $categories = [
            'laboratory' => LabTest::class,
            'pharmacy' => Drug::class,
            'radiology' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
            'dialysis' => Dialysis::class,
        ];

        $path = $this->csvFile->getRealPath();
        $file = fopen($path, 'r');
        fgetcsv($file); // skip header

        $count = 0;
        while (($row = fgetcsv($file)) !== FALSE) {
            if (count($row) < 5) continue;
            
            $category = strtolower($row[0]);
            $serviceId = $row[1];
            $customPrice = $row[4];

            if (isset($categories[$category])) {
                $modelClass = $categories[$category];
                if ($customPrice !== '' && $customPrice !== null) {
                    HmoServicePrice::updateOrCreate(
                        [
                            'hmo_plan_id'  => $planId,
                            'service_id'   => $serviceId,
                            'service_type' => $modelClass,
                        ],
                        ['price' => $customPrice]
                    );
                    $count++;
                } else {
                    HmoServicePrice::where([
                        'hmo_plan_id'  => $planId,
                        'service_id'   => $serviceId,
                        'service_type' => $modelClass,
                    ])->delete();
                }
            }
        }

        fclose($file);
        $this->reset('csvFile');
        $this->loadAllPricingData();
        
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => "$count prices updated from bulk import."
        ]);
    }

    public function updatedCsvFile()
    {
        // Handle CSV import when file is uploaded via the new UI
    }

    public function render()
    {
        $groups = HmoGroup::query()
            ->when($this->groupSearch, fn($q) => $q->where('name', 'like', '%' . $this->groupSearch . '%'))
            ->withCount('plans')
            ->orderBy('name')
            ->paginate($this->groupPerPage, ['*'], 'groupsPage');

        $plans = $this->selectedGroupId 
            ? HmoPlan::query()
                ->where('hmo_id', $this->selectedGroupId)
                ->when($this->planSearch, fn($q) => $q->where('name', 'like', '%' . $this->planSearch . '%'))
                ->orderBy('name')
                ->paginate($this->planPerPage, ['*'], 'plansPage')
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, $this->planPerPage);

        return view('livewire.settings.hmo.hmo-group-plan-manager', [
            'groups' => $groups,
            'plans'  => $plans,
        ]);
    }
}
