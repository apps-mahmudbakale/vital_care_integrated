<?php

namespace App\Livewire;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\Scopes\BranchScope;
use Livewire\Component;
use Livewire\WithPagination;

class PatientsList extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $search = '';
    public $filterBranchId = '';
    public $viewMode = 'table'; // 'table' or 'card'

    public function toggleView(string $mode): void
    {
        $this->viewMode = $mode;
        $this->resetPage();
    }

    public function render()
    {
        $settings = app(\App\Settings\SystemSettings::class);
        $isSuperAdmin = auth()->user()->hasRole('super-admin');

        // Query all patients without branch scoping
        $query = Patient::withoutGlobalScope(BranchScope::class)->with('user');

        if ($isSuperAdmin && $this->filterBranchId) {
            $query->where('branch_id', $this->filterBranchId);
        }

        $patients = $query->where(function ($q) {
                $q->where('hospital_no', 'like', '%' . $this->search . '%')
                    ->orWhere('phone', 'like', '%' . $this->search . '%')
                    ->orWhereHas('user', function ($q2) {
                        $q2->where('firstname', 'like', '%' . $this->search . '%')
                            ->orWhere('lastname', 'like', '%' . $this->search . '%');
                    });
            })
            ->latest()
            ->paginate($this->viewMode === 'card' ? 12 : 20);

        $branches = $isSuperAdmin ? Branch::orderBy('name')->get() : collect();

        return view('livewire.patients-list', compact('patients', 'settings', 'branches', 'isSuperAdmin'));
    }
}
