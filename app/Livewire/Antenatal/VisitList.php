<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use Livewire\Component;

class VisitList extends Component
{
    public AntenatalEnrollment $enrollment;

    public function mount(AntenatalEnrollment $enrollment): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);
        $this->enrollment = $enrollment;
    }

    /** Delete only visits that belong to this enrolment. */
    public function deleteVisit(int $visitId): void
    {
        abort_unless(auth()->user()?->can('delete-antenatal'), 403);

        AntenatalVisit::whereKey($visitId)
            ->where('antenatal_enrollment_id', $this->enrollment->id)
            ->firstOrFail()
            ->delete();

        session()->flash('success', 'Visit deleted.');
    }

    public function render()
    {
        return view('livewire.antenatal.visit-list', [
            'visits' => $this->enrollment->visits()->latest('visit_date')->get(),
        ]);
    }
}
