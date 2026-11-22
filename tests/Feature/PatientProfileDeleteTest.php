<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PatientProfileDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);

        Permission::findOrCreate('delete-patients', 'web');
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function act(?User $user = null)
    {
        return $this->actingAs($user ?? $this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_profile_menu_shows_delete_profile_for_users_with_permission(): void
    {
        $this->staff->givePermissionTo('delete-patients');

        $response = $this->act()->get(route('app.patients.show', $this->patient));

        $response->assertOk()
            ->assertSee('Delete Profile')
            ->assertSee('id="delete-patient-form"', false)
            ->assertSee(route('app.patients.destroy', $this->patient), false);
    }

    public function test_profile_menu_hides_delete_profile_without_permission(): void
    {
        $response = $this->act()->get(route('app.patients.show', $this->patient));

        $response->assertOk()
            ->assertDontSee('Delete Profile')
            ->assertDontSee('id="delete-patient-form"', false);
    }

    public function test_delete_profile_soft_deletes_patient_and_keeps_user_account(): void
    {
        $this->staff->givePermissionTo('delete-patients');

        $response = $this->act()->delete(route('app.patients.destroy', $this->patient));

        $response->assertRedirect(route('app.patients.index'))
            ->assertSessionHas('success', 'Patient profile deleted successfully.');

        $this->assertSoftDeleted('patients', ['id' => $this->patient->id]);
        $this->assertDatabaseHas('users', ['id' => $this->patient->user_id]);
        $this->assertNull(Patient::find($this->patient->id));
        $this->assertNotNull(Patient::withTrashed()->find($this->patient->id));
    }

    public function test_delete_profile_requires_permission(): void
    {
        $response = $this->act()->delete(route('app.patients.destroy', $this->patient));

        $response->assertForbidden();

        $this->assertDatabaseHas('patients', [
            'id' => $this->patient->id,
            'deleted_at' => null,
        ]);
    }
}
