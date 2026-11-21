<?php

namespace Tests\Feature\Antenatal;

use App\Livewire\Antenatal\VisitList;
use App\Livewire\Antenatal\VisitWizard;
use App\Livewire\Patients\AntenatalNotes;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalNote;
use App\Models\AntenatalVisit;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use App\Services\BranchSettingsService;
use App\Settings\SystemSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['read-antenatal', 'create-antenatal', 'update-antenatal', 'delete-antenatal'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);
    }

    private function userWithPermissions(array $permissions = ['read-antenatal', 'create-antenatal', 'update-antenatal', 'delete-antenatal']): User
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_wizard_validates_each_step_before_advancing(): void
    {
        $this->userWithPermissions();
        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);

        $wizard = Livewire::test(VisitWizard::class, ['enrollment' => $enrollment])
            ->set('visit_date', null)
            ->call('nextStep');

        $wizard->assertHasErrors('step1.visit_date')
            ->assertSet('currentStep', 1);

        $wizard->set('visit_date', now()->format('Y-m-d\TH:i'))
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 2);
    }

    public function test_wizard_saves_the_visit_through_charting_service(): void
    {
        $this->userWithPermissions();
        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);

        $enrollment = AntenatalEnrollment::factory()->create([
            'branch_id' => $this->branch->id,
            'bill_ref' => 'ANC-WIZARD-REF',
        ]);

        $wizard = Livewire::test(VisitWizard::class, ['enrollment' => $enrollment])
            ->set('weight_kg', 68.5)
            ->set('systolic', 118)
            ->set('diastolic', 76)
            ->set('complaint', '<p>Abdominal discomfort</p>')
            ->set('assessment', '<p>Stable</p>')
            ->set('plan', '<p>Review in two weeks</p>')
            ->set('diagnoses', [])
            ->set('investigations', [])
            ->set('prescriptions', [])
            ->call('saveAndComplete');

        $visit = AntenatalVisit::firstOrFail();

        $wizard->assertRedirect(route('app.antenatal-enrollments.visits.show', ['visit' => $visit]));

        $this->assertSame(AntenatalVisit::STATUS_COMPLETED, $visit->fresh()->status);
        $this->assertSame('<p>Abdominal discomfort</p>', $visit->complaint);
        $this->assertSame('<p>Review in two weeks</p>', $visit->plan);
        $this->assertSame($enrollment->id, $visit->antenatal_enrollment_id);
        $this->assertDatabaseCount('antenatal_visits', 1);
    }

    public function test_wizard_rejects_a_visit_from_another_enrollment(): void
    {
        $this->userWithPermissions();

        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $otherEnrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $foreignVisit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $otherEnrollment->id,
        ]);

        Livewire::test(VisitWizard::class, [
            'enrollment' => $enrollment,
            'visit' => $foreignVisit,
        ])->assertStatus(404);
    }

    public function test_episode_can_be_closed_and_reopened(): void
    {
        $this->userWithPermissions(['read-antenatal', 'update-antenatal']);
        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);

        $this->post(route('app.antenatal-enrollments.complete', $enrollment))
            ->assertRedirect(route('app.antenatal-enrollments.show', $enrollment));

        $this->assertFalse($enrollment->fresh()->is_active);
        $this->assertNotNull($enrollment->fresh()->completed_at);

        $this->post(route('app.antenatal-enrollments.reopen', $enrollment))
            ->assertRedirect(route('app.antenatal-enrollments.show', $enrollment));

        $enrollment->refresh();
        $this->assertTrue($enrollment->is_active);
        $this->assertNull($enrollment->completed_at);
        $this->assertNull($enrollment->completed_by_id);
    }

    public function test_antenatal_routes_deny_users_without_permissions(): void
    {
        $this->userWithPermissions([]);
        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $visit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);

        $this->get(route('app.antenatal-enrollments.index'))->assertForbidden();
        $this->post(route('app.antenatal-enrollments.visits.store', $enrollment), [])->assertForbidden();
        $this->patch(route('app.antenatal-enrollments.update', $enrollment), [])->assertForbidden();
        $this->delete(route('app.antenatal-enrollments.visits.destroy', ['visit' => $visit]))->assertForbidden();
    }

    public function test_sidebar_flag_controls_antenatal_link_visibility(): void
    {
        $this->userWithPermissions(['read-antenatal']);

        $settings = app(SystemSettings::class);
        $settings->show_antenatal = false;
        $settings->save();

        $this->get(route('app.antenatal-enrollments.index'))
            ->assertOk()
            ->assertDontSee(route('app.antenatal-enrollments.index'), false);

        $settings->show_antenatal = true;
        $settings->save();

        $this->assertTrue(BranchSettingsService::resolve($this->branch->id)->show_antenatal);

        $this->get(route('app.antenatal-enrollments.index'))
            ->assertOk()
            ->assertSee(route('app.antenatal-enrollments.index'), false);
    }

    public function test_visit_deletion_is_scoped_to_the_mounted_enrollment(): void
    {
        $this->userWithPermissions(['read-antenatal', 'delete-antenatal']);

        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $otherEnrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);

        $visit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);
        $otherVisit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $otherEnrollment->id]);

        $this->expectException(ModelNotFoundException::class);

        Livewire::test(VisitList::class, ['enrollment' => $enrollment])
            ->call('deleteVisit', $otherVisit->id);
    }

    public function test_own_visit_can_be_deleted_from_the_scoped_list(): void
    {
        $this->userWithPermissions(['read-antenatal', 'delete-antenatal']);

        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $visit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);

        Livewire::test(VisitList::class, ['enrollment' => $enrollment])
            ->call('deleteVisit', $visit->id);

        $this->assertSoftDeleted('antenatal_visits', ['id' => $visit->id]);
    }

    public function test_antenatal_workflow_pages_render(): void
    {
        $this->userWithPermissions();
        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $visit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);

        $urls = [
            route('app.antenatal-enrollments.index'),
            route('app.antenatal-enrollments.create'),
            route('app.antenatal-enrollments.show', $enrollment),
            route('app.antenatal-enrollments.edit', $enrollment),
            route('app.antenatal-enrollments.visits.index', $enrollment),
            route('app.antenatal-enrollments.visits.create', $enrollment),
            route('app.antenatal-enrollments.visits.show', ['visit' => $visit]),
            route('app.antenatal-enrollments.visits.edit', ['visit' => $visit]),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_note_deletion_is_scoped_to_the_enrollment(): void
    {
        $user = $this->userWithPermissions(['read-antenatal']);

        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $otherEnrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);

        $note = AntenatalNote::factory()->create([
            'antenatal_enrollment_id' => $enrollment->id,
            'user_id' => $user->id,
        ]);
        $otherNote = AntenatalNote::factory()->create([
            'antenatal_enrollment_id' => $otherEnrollment->id,
            'user_id' => $user->id,
        ]);

        $this->expectException(ModelNotFoundException::class);

        Livewire::test(AntenatalNotes::class, ['enrollment' => $enrollment])
            ->call('deleteNote', $otherNote->id);
    }
}
