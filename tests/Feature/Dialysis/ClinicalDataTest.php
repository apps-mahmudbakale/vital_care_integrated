<?php

namespace Tests\Feature\Dialysis;

use App\Livewire\Dialysis\LabResults;
use App\Livewire\Dialysis\MachineInfoForm;
use App\Livewire\Dialysis\Measurements;
use App\Livewire\Dialysis\Medications;
use App\Livewire\Dialysis\PrescriptionForm;
use App\Livewire\Dialysis\TreatmentInfo;
use App\Models\Branch;
use App\Models\DialysisSession;
use App\Models\DrugGeneric;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\User;
use App\Models\VitalReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ClinicalDataTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);

        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch);
        foreach (['read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis'] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($this->user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeSession(): DialysisSession
    {
        return DialysisSession::factory()->create(['branch_id' => $this->branch->id]);
    }

    public function test_prescription_is_saved_and_reloaded_for_one_session_only(): void
    {
        $session = $this->makeSession();

        Livewire::test(PrescriptionForm::class, ['dialysisSession' => $session])
            ->set('dialyzer_make', 'Fresenius')
            ->set('base_sodium_level', 138)
            ->set('primary_access', 'avf')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dialysis_prescriptions', [
            'dialysis_session_id' => $session->id,
            'dialyzer_make' => 'Fresenius',
            'primary_access' => 'avf',
        ]);

        $this->assertSame('Fresenius', $session->fresh()->prescription->dialyzer_make);

        $other = $this->makeSession();
        $this->assertNull($other->fresh()->prescription);
    }

    public function test_machine_information_is_saved(): void
    {
        $session = $this->makeSession();

        Livewire::test(MachineInfoForm::class, ['dialysisSession' => $session])
            ->set('machine_conductivity', '14.2')
            ->set('alarms_test_passed', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dialysis_machine_infos', [
            'dialysis_session_id' => $session->id,
            'machine_conductivity' => '14.2',
            'alarms_test_passed' => 1,
        ]);
    }

    public function test_pre_and_post_treatment_rows_are_kept_separately(): void
    {
        $session = $this->makeSession();

        $component = Livewire::test(TreatmentInfo::class, ['dialysisSession' => $session])
            ->set('weight', 72.4)
            ->set('systolic', 130)
            ->call('save')
            ->assertHasNoErrors();

        $component->call('switchType', 'post')
            ->set('weight', 70.8)
            ->set('systolic', 122)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('dialysis_treatment_infos', 2);
        $this->assertDatabaseHas('dialysis_treatment_infos', [
            'dialysis_session_id' => $session->id,
            'type' => 'pre',
            'weight' => 72.40,
        ]);
        $this->assertDatabaseHas('dialysis_treatment_infos', [
            'dialysis_session_id' => $session->id,
            'type' => 'post',
            'weight' => 70.80,
        ]);
    }

    public function test_lab_results_repeater_saves_multiple_rows(): void
    {
        $session = $this->makeSession();
        $category = LabCategory::create(['name' => 'Biochemistry']);
        $first = LabTest::create(['lab_category_id' => $category->id, 'name' => 'Urea', 'price' => 500]);
        $second = LabTest::create(['lab_category_id' => $category->id, 'name' => 'Creatinine', 'price' => 500]);

        Livewire::test(LabResults::class, ['dialysisSession' => $session])
            ->set('rows.0.type', 'pre')
            ->set('rows.0.lab_test_id', $first->id)
            ->set('rows.0.value', '18.2')
            ->call('addRow')
            ->set('rows.1.type', 'post')
            ->set('rows.1.lab_test_id', $second->id)
            ->set('rows.1.value', '9.1')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('dialysis_lab_results', 2);
        $this->assertDatabaseHas('dialysis_lab_results', [
            'dialysis_session_id' => $session->id,
            'lab_test_id' => $first->id,
            'value' => '18.2',
        ]);
    }

    public function test_medications_require_a_drug_or_generic_and_are_scoped(): void
    {
        $session = $this->makeSession();

        Livewire::test(Medications::class, ['dialysisSession' => $session])
            ->call('save')
            ->assertHasErrors('rows.0.drug_id');

        $generic = DrugGeneric::create(['name' => 'Normal saline']);

        Livewire::test(Medications::class, ['dialysisSession' => $session])
            ->set('rows.0.generic_id', $generic->id)
            ->set('rows.0.dosage', '1000 ml')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dialysis_medications', [
            'dialysis_session_id' => $session->id,
            'generic_id' => $generic->id,
            'dosage' => '1000 ml',
        ]);

        $this->assertSame(0, $this->makeSession()->fresh()->medications()->count());
    }

    public function test_measurements_are_saved_and_scoped_to_the_session(): void
    {
        $session = $this->makeSession();
        $vital = VitalReference::create(['name' => 'Blood pressure']);

        Livewire::test(Measurements::class, ['dialysisSession' => $session])
            ->set('rows.0.vital_reference_id', $vital->id)
            ->set('rows.0.value', '120/80')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dialysis_measurements', [
            'dialysis_session_id' => $session->id,
            'vital_reference_id' => $vital->id,
            'value' => '120/80',
        ]);

        $this->assertSame(0, $this->makeSession()->fresh()->measurements()->count());
    }

    public function test_a_read_only_user_cannot_save_clinical_data(): void
    {
        $session = $this->makeSession();

        $reader = User::factory()->create();
        $reader->branches()->attach($this->branch);
        $reader->givePermissionTo(Permission::findOrCreate('read-dialysis', 'web'));
        $this->actingAs($reader);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::test(PrescriptionForm::class, ['dialysisSession' => $session])
            ->set('dialyzer_make', 'Nipro')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseCount('dialysis_prescriptions', 0);
    }
}
