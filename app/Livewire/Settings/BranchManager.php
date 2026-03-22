<?php

namespace App\Livewire\Settings;

use App\Models\Branch;
use Livewire\Component;

class BranchManager extends Component
{
    public function render()
    {
        return view('livewire.settings.branch-manager', [
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }
}
