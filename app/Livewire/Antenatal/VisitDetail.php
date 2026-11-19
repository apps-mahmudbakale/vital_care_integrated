<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use Livewire\Component;

class VisitDetail extends Component
{
    public AntenatalVisit $visit;
    public AntenatalEnrollment $enrollment;

    public function mount(AntenatalVisit $visit, ...$params): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);

        $this->visit = $visit;

        $enrollment = $params[0] ?? null;
        if ($enrollment && !$enrollment instanceof AntenatalEnrollment) {
            $enrollment = AntenatalEnrollment::findOrFail($enrollment);
        }

        $this->enrollment = $enrollment ?? $visit->enrollment;
        abort_unless($this->visit->antenatal_enrollment_id === $this->enrollment->id, 404);
    }

    /** Delete is always scoped to the enrolment this component was mounted with. */
    public function deleteVisit(): void
    {
        abort_unless(auth()->user()?->can('delete-antenatal'), 403);

        AntenatalVisit::whereKey($this->visit->id)
            ->where('antenatal_enrollment_id', $this->enrollment->id)
            ->firstOrFail()
            ->delete();

        $this->redirectRoute('app.antenatal-enrollments.show', $this->enrollment);
    }

    public function render()
    {
        $this->visit->loadMissing([
            'author', 'notes.user', 'vitals.reference', 'diagnoses.icd10',
            'labRequests.test', 'radiologyRequests.test', 'drugRequests.drug',
        ]);

        return view('livewire.antenatal.visit-detail', [
            'enrollment' => $this->enrollment,
        ]);
    }
}
