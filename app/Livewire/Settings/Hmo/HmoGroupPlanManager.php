<?php

namespace App\Livewire\Settings\Hmo;

use App\Models\HmoGroup;
use App\Models\HmoPlan;
use Livewire\Component;
use Livewire\WithFileUploads;

class HmoGroupPlanManager extends Component
{
    use WithFileUploads;

    public $groups;
    public $selectedGroupId;
    public $groupName, $groupPhone, $groupEmail, $groupAddress;
    public $planName, $planEnrollment, $planSignup, $planMax, $planIsInsurance = false, $planLogo;
    
    public $isEditingGroup = false;
    public $isEditingPlan = false;
    public $selectedPlanId;

    protected $rules = [
        'groupName' => 'required|string|max:255',
        'groupEmail' => 'nullable|email',
    ];

    public function mount()
    {
        $this->loadGroups();
    }

    public function loadGroups()
    {
        $this->groups = HmoGroup::with('plans')->get();
    }

    public function saveGroup()
    {
        $this->validate();

        if ($this->isEditingGroup) {
            $group = HmoGroup::find($this->selectedGroupId);
            $group->update([
                'name' => $this->groupName,
                'phone' => $this->groupPhone,
                'email' => $this->groupEmail,
                'address' => $this->groupAddress,
            ]);
        } else {
            HmoGroup::create([
                'name' => $this->groupName,
                'phone' => $this->groupPhone,
                'email' => $this->groupEmail,
                'address' => $this->groupAddress,
            ]);
        }

        $this->resetGroupForm();
        $this->loadGroups();
        $this->dispatch('hide-group-modal');
        session()->flash('success', 'HMO Group saved successfully.');
    }

    public function createGroup()
    {
        $this->resetGroupForm();
        $this->dispatch('show-group-modal');
    }

    public function editGroup($id)
    {
        $group = HmoGroup::find($id);
        $this->selectedGroupId = $id;
        $this->groupName = $group->name;
        $this->groupPhone = $group->phone;
        $this->groupEmail = $group->email;
        $this->groupAddress = $group->address;
        $this->isEditingGroup = true;
        $this->dispatch('show-group-modal');
    }

    public function resetGroupForm()
    {
        $this->groupName = '';
        $this->groupPhone = '';
        $this->groupEmail = '';
        $this->groupAddress = '';
        $this->selectedGroupId = null;
        $this->isEditingGroup = false;
    }

    public function selectGroup($id)
    {
        $this->selectedGroupId = $id;
        $this->resetPlanForm();
    }

    public function savePlan()
    {
        $this->validate([
            'planName' => 'required|string|max:255',
        ]);

        $data = [
            'name' => $this->planName,
            'hmo_id' => $this->selectedGroupId,
            'enrollment_amount' => $this->planEnrollment,
            'signup_amount' => $this->planSignup,
            'max_no' => $this->planMax,
            'is_insurance' => $this->planIsInsurance,
        ];

        if ($this->planLogo) {
            $data['logo'] = $this->planLogo->store('hmo_logos', 'public');
        }

        if ($this->isEditingPlan) {
            HmoPlan::find($this->selectedPlanId)->update($data);
        } else {
            HmoPlan::create($data);
        }

        $this->resetPlanForm();
        $this->loadGroups();
        $this->dispatch('hide-plan-modal');
        session()->flash('success', 'Plan saved successfully.');
    }

    public function createPlan()
    {
        $this->resetPlanForm();
        $this->dispatch('show-plan-modal');
    }

    public function editPlan($id)
    {
        $plan = HmoPlan::find($id);
        $this->selectedPlanId = $id;
        $this->planName = $plan->name;
        $this->planEnrollment = $plan->enrollment_amount;
        $this->planSignup = $plan->signup_amount;
        $this->planMax = $plan->max_no;
        $this->planIsInsurance = (bool)$plan->is_insurance;
        $this->isEditingPlan = true;
        $this->dispatch('show-plan-modal');
    }

    public function resetPlanForm()
    {
        $this->planName = '';
        $this->planEnrollment = '';
        $this->planSignup = '';
        $this->planMax = '';
        $this->planIsInsurance = false;
        $this->planLogo = null;
        $this->selectedPlanId = null;
        $this->isEditingPlan = false;
    }

    public function deleteGroup($id)
    {
        HmoGroup::find($id)->delete();
        $this->loadGroups();
        session()->flash('success', 'HMO Group deleted.');
    }

    public function deletePlan($id)
    {
        HmoPlan::find($id)->delete();
        $this->loadGroups();
        session()->flash('success', 'Plan deleted.');
    }

    public function render()
    {
        return view('livewire.settings.hmo.hmo-group-plan-manager');
    }
}
