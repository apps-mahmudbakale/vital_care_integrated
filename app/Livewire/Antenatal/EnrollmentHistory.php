<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\Patient;
use Livewire\Component;

class EnrollmentHistory extends Component
{
    public Patient $patient;

    public function mount(Patient $patient): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);
        $this->patient = $patient;
    }

    public function render()
    {
        return view('livewire.antenatal.enrollment-history', [
            'enrollments' => AntenatalEnrollment::where('patient_id', $this->patient->id)
                ->with('package')
                ->latest('start_date')
                ->get(),
        ]);
    }
}
