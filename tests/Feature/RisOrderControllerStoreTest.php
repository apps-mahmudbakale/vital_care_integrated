<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\RadiologyCategory;
use App\Models\RadiologyTest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisOrderControllerStoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Branch $branch;
    protected RadiologyTest $test;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-receptionist', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'patient', 'guard_name' => 'web']);

        // Create a branch with RIS enabled
        $this->branch = Branch::factory()->create();
        BranchSettings::factory()->create([
            'branch_id' => $this->branch->id,
            'ris_mode_enabled' => true,
        ]);

        // Create a radiology category and test
        $category = RadiologyCategory::factory()->create(['name' => 'X-Ray']);
        $this->test = RadiologyTest::factory()->create([
            'radiology_category_id' => $category->id,
            'name' => 'Chest X-Ray',
        ]);

        // Create a user with radiology-receptionist role
        $this->user = User::factory()->create();
        $this->user->assignRole('radiology-receptionist');
    }

    public function test_store_creates_order_with_valid_data()
    {
        $data = [
            'subject_name' => 'John Doe',
            'subject_dob' => '1990-01-15',
            'subject_sex' => 'M',
            'subject_phone' => '1234567890',
            'radiology_test_id' => $this->test->id,
            'priority' => 'Routine',
            'referring_clinician' => 'Dr. Smith',
            'referring_facility' => 'City Hospital',
            'clinical_indication' => 'Chest pain evaluation',
        ];

        $response = $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('ris_orders', [
            'subject_name' => 'John Doe',
            'priority' => 'Routine',
            'status' => 'Pending',
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_store_requires_subject_name()
    {
        $data = [
            'subject_dob' => '1990-01-15',
            'radiology_test_id' => $this->test->id,
            'priority' => 'Routine',
        ];

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data)
            ->assertSessionHasErrors('subject_name');
    }

    public function test_store_requires_radiology_test_id()
    {
        $data = [
            'subject_name' => 'John Doe',
            'priority' => 'Routine',
        ];

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data)
            ->assertSessionHasErrors('radiology_test_id');
    }

    public function test_store_requires_priority()
    {
        $data = [
            'subject_name' => 'John Doe',
            'radiology_test_id' => $this->test->id,
        ];

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data)
            ->assertSessionHasErrors('priority');
    }

    public function test_store_validates_priority_enum()
    {
        $data = [
            'subject_name' => 'John Doe',
            'radiology_test_id' => $this->test->id,
            'priority' => 'InvalidPriority',
        ];

        $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data)
            ->assertSessionHasErrors('priority');
    }

    public function test_store_enforces_rbac()
    {
        $unauthorizedUser = User::factory()->create();
        $unauthorizedUser->assignRole('patient');

        $data = [
            'subject_name' => 'John Doe',
            'radiology_test_id' => $this->test->id,
            'priority' => 'Routine',
        ];

        $this->actingAs($unauthorizedUser)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->post(route('app.ris.orders.store'), $data)
            ->assertStatus(403);
    }
}
