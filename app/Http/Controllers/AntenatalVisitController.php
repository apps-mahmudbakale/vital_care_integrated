<?php

namespace App\Http\Controllers;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use Illuminate\Http\Request;

class AntenatalVisitController extends Controller
{
    public function index(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('read-antenatal');

        return view('antenatal.visits.index', [
            'enrollment' => $antenatal_enrollment,
            'visits' => $antenatal_enrollment->visits()->latest('visit_date')->get(),
        ]);
    }

    public function create(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('create-antenatal');
        abort_unless($antenatal_enrollment->is_active, 403, 'This antenatal episode is closed.');

        return view('antenatal.visits.create', [
            'enrollment' => $antenatal_enrollment,
            'visit' => null,
        ]);
    }

    public function store(Request $request, AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('create-antenatal');
        abort_unless($antenatal_enrollment->is_active, 403, 'This antenatal episode is closed.');

        $data = $this->validateVisit($request);

        $visit = $antenatal_enrollment->visits()->create($data + [
            'patient_id' => $antenatal_enrollment->patient_id,
            'status' => AntenatalVisit::STATUS_DRAFT,
        ]);

        return redirect()->route('app.antenatal-enrollments.visits.edit', ['visit' => $visit])
            ->with('success', 'Visit draft created. Complete the wizard to chart it.');
    }

    public function show(AntenatalVisit $visit)
    {
        $this->authorize('read-antenatal');

        $visit->load([
            'enrollment.patient.user',
            'author',
            'notes.user',
            'vitals.reference',
            'diagnoses.icd10',
            'labRequests.test',
            'radiologyRequests.test',
            'drugRequests.drug',
        ]);

        return view('antenatal.visits.show', [
            'visit' => $visit,
            'enrollment' => $visit->enrollment,
        ]);
    }

    public function edit(AntenatalVisit $visit)
    {
        $this->authorize('update-antenatal');

        return view('antenatal.visits.edit', [
            'visit' => $visit,
            'enrollment' => $visit->enrollment,
        ]);
    }

    public function update(Request $request, AntenatalVisit $visit)
    {
        $this->authorize('update-antenatal');
        abort_unless($visit->status === AntenatalVisit::STATUS_DRAFT, 403, 'Completed visits cannot be edited here.');

        $visit->update($this->validateVisit($request));

        return redirect()->route('app.antenatal-enrollments.visits.show', ['visit' => $visit])
            ->with('success', 'Visit updated.');
    }

    public function destroy(AntenatalVisit $visit)
    {
        $this->authorize('delete-antenatal');

        $enrollment = $visit->enrollment;
        $visit->delete();

        return redirect()->route('app.antenatal-enrollments.show', $enrollment)
            ->with('success', 'Visit deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVisit(Request $request): array
    {
        return $request->validate([
            'visit_date' => ['nullable', 'date'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'systolic' => ['nullable', 'integer', 'min:0'],
            'diastolic' => ['nullable', 'integer', 'min:0'],
            'pulse' => ['nullable', 'integer', 'min:0'],
            'temperature' => ['nullable', 'numeric', 'min:0'],
            'fundal_height_cm' => ['nullable', 'numeric', 'min:0'],
            'fetal_heart_rate' => ['nullable', 'integer', 'min:0'],
            'presentation' => ['nullable', 'string', 'max:50'],
            'lie' => ['nullable', 'string', 'max:50'],
            'engagement' => ['nullable', 'string', 'max:50'],
            'complaint' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date'],
        ]);
    }
}
