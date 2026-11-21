<?php

namespace Tests\Feature\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalNote;
use App\Models\AntenatalVisit;
use App\Models\Branch;
use App\Models\Diagnosis;
use App\Models\LabRequest;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create();
        session(['active_branch_id' => $this->branch->id]);
    }

    public function test_factory_creates_a_visit_linked_to_the_enrollments_patient(): void
    {
        $visit = AntenatalVisit::factory()->create();

        $this->assertNotNull($visit->visit_no);
        $this->assertSame($visit->enrollment->patient_id, $visit->patient_id);
        $this->assertSame($this->branch->id, $visit->branch_id);
        $this->assertSame(AntenatalVisit::STATUS_DRAFT, $visit->status);
        $this->assertTrue($visit->patient->is($visit->enrollment->patient));
    }

    public function test_visit_numbers_increment_per_enrollment_and_survive_soft_deletes(): void
    {
        $enrollment = AntenatalEnrollment::factory()->create();
        $otherEnrollment = AntenatalEnrollment::factory()->create();

        $first = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);
        $second = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);

        $first->delete();

        $third = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);
        $other = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $otherEnrollment->id]);

        $this->assertSame(1, $first->visit_no);
        $this->assertSame(2, $second->visit_no);
        $this->assertSame(3, $third->visit_no);
        $this->assertSame(1, $other->visit_no);
    }

    public function test_visit_relations_are_scoped_to_the_visit(): void
    {
        $visit = AntenatalVisit::factory()->create();
        $otherVisit = AntenatalVisit::factory()->create();

        $note = AntenatalNote::factory()->create([
            'antenatal_enrollment_id' => $visit->antenatal_enrollment_id,
            'antenatal_visit_id' => $visit->id,
        ]);
        AntenatalNote::factory()->create([
            'antenatal_enrollment_id' => $otherVisit->antenatal_enrollment_id,
            'antenatal_visit_id' => $otherVisit->id,
        ]);

        $labRequest = LabRequest::create([
            'patient_id' => $visit->patient_id,
            'test_id' => 1,
            'user_id' => $visit->user_id ?? 1,
            'request_ref' => 'VISIT-REF',
            'priority' => 'Regular',
            'status' => 'Pending',
            'antenatal_enrollment_id' => $visit->antenatal_enrollment_id,
            'antenatal_visit_id' => $visit->id,
        ]);

        $this->assertTrue($visit->notes->first()->is($note));
        $this->assertCount(1, $visit->notes);
        $this->assertCount(1, $visit->labRequests);
        $this->assertTrue($visit->labRequests->first()->is($labRequest));
        $this->assertTrue($labRequest->antenatalVisit->is($visit));
    }

    public function test_branch_scope_hides_visits_from_other_branches(): void
    {
        $otherBranch = Branch::factory()->create();
        $localVisit = AntenatalVisit::factory()->create();

        $remoteEnrollment = AntenatalEnrollment::factory()->create(['branch_id' => $otherBranch->id]);
        $remoteVisit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $remoteEnrollment->id,
            'branch_id' => $otherBranch->id,
        ]);

        $this->assertCount(1, AntenatalVisit::all());
        $this->assertTrue(AntenatalVisit::first()->is($localVisit));
        $this->assertFalse(AntenatalVisit::all()->contains(fn ($visit) => $visit->is($remoteVisit)));
    }

    public function test_mark_completed_sets_the_status(): void
    {
        $visit = AntenatalVisit::factory()->create();

        $visit->markCompleted();

        $this->assertSame(AntenatalVisit::STATUS_COMPLETED, $visit->fresh()->status);
    }
}
