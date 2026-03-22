<?php

namespace App\Livewire;

use App\Models\Branch;
use Livewire\Component;

class BranchSwitcher extends Component
{
    public function switchBranch(int $branchId)
    {
        $user = auth()->user();
        $branch = $user->branches()->where('branches.id', $branchId)->first();

        if (!$branch) {
            return;
        }

        session(['active_branch_id' => $branchId]);
        $this->redirect(route('app.dashboard'));
    }

    public function render()
    {
        $activeBranchId = session('active_branch_id');
        $branches = auth()->user()
            ->branches()
            ->where('branches.is_active', true)
            ->orderBy('branches.name')
            ->get();
        $activeBranch = $branches->firstWhere('id', $activeBranchId);

        return view('livewire.branch-switcher', compact('branches', 'activeBranch'));
    }
}
