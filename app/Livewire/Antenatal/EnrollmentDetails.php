<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use Livewire\Component;

class EnrollmentDetails extends Component
{
    public AntenatalEnrollment $enrollment;

    public function mount(AntenatalEnrollment $enrollment): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);
        $this->enrollment = $enrollment;
    }

    public function render()
    {
        return view('livewire.antenatal.enrollment-details');
    }
}
