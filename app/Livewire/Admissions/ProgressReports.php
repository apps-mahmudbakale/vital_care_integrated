<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use Livewire\Component;

class ProgressReports extends Component
{
    public Admission $admission;

    #[\Livewire\Attributes\On('refreshProgressReports')]
    public function refreshReports()
    {
        $this->admission->load('progressReports.user');
    }

    public function render()
    {
        return view('livewire.admissions.progress-reports');
    }
}
