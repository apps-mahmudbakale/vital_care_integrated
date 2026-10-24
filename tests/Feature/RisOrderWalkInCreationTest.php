<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\RadiologyCategory;
use App\Models\RisOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesOrthanc;
use Tests\TestCase;

class RisOrderWalkInCreationTest extends TestCase
{
    use FakesOrthanc, RefreshDatabase;

    protected User $user;

    protected Branch $branch;

    protected RadiologyCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-receptionist', 'guard_name' => 'web']);

        // Create a branch with RIS enabled
        $this->branch = Branch::factory()->create();
        BranchSettings::factory()->create([
            'branch_id' => $this->branch->id,
            'ris_mode_enabled' => true,
        ]);

        // Create a radiology category (the order's modality)
        $this->category = RadiologyCategory::factory()->create(['name' => 'X-Ray']);

        // Create a user with radiology-receptionist role
        $this->user = User::factory()->create();
        $this->user->assignRole('radiology-receptionist');

        // Assign user to the branch
        $this->user->branches()->attach($this->branch->id);

        $this->fakeOrthanc();
    }

    // Feature: standalone-ris, Property 2: Walk-in order creation without patient
    public function test_walk_in_order_creation_persists_all_demographic_fields()
    {
        // Validates: Requirements 2.1
        // Post 100 random valid demographic combinations without patient_id
        // and assert each persists all demographic fields unchanged

        foreach (range(1, 100) as $_) {
            $demographics = [
                'subject_name' => fake()->name(),
                'subject_dob' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
                'subject_sex' => fake()->randomElement(['M', 'F', 'Other']),
                'subject_phone' => fake()->phoneNumber(),
            ];

            $data = array_merge($demographics, [
                'radiology_category_id' => $this->category->id,
                'dicom_file' => $this->dicomFile(),
                'priority' => fake()->randomElement(['Routine', 'Urgent', 'STAT']),
                'referring_clinician' => fake()->optional(0.7)->name(),
                'referring_facility' => fake()->optional(0.7)->company(),
                'clinical_indication' => fake()->optional(0.7)->sentence(),
            ]);

            $response = $this->actingAs($this->user)
                ->withSession(['active_branch_id' => $this->branch->id])
                ->post(route('app.ris.orders.store'), $data);

            $response->assertRedirect();

            // Verify the order was created with all demographic fields persisted unchanged
            $this->assertDatabaseHas('ris_orders', [
                'subject_name' => $demographics['subject_name'],
                'subject_sex' => $demographics['subject_sex'],
                'subject_phone' => $demographics['subject_phone'],
                'patient_id' => null, // No patient linked
                'branch_id' => $this->branch->id,
            ]);

            // Also verify by fetching the order and checking all fields match
            $order = RisOrder::where('subject_name', $demographics['subject_name'])
                ->where('subject_phone', $demographics['subject_phone'])
                ->first();

            $this->assertNotNull($order);
            $this->assertEquals($demographics['subject_name'], $order->subject_name);
            $this->assertEquals($demographics['subject_dob'], $order->subject_dob->format('Y-m-d'));
            $this->assertEquals($demographics['subject_sex'], $order->subject_sex);
            $this->assertEquals($demographics['subject_phone'], $order->subject_phone);
            $this->assertNull($order->patient_id);
        }
    }

    // Feature: standalone-ris, Property 4: Priority constraint
    public function test_priority_constraint_rejects_invalid_values_and_accepts_valid_values()
    {
        // Validates: Requirements 2.4
        // Submit orders with invalid priority values and assert validation rejection;
        // submit valid values and assert acceptance

        // Test invalid priority values
        $invalidPriorities = ['Low', 'High', 'Normal', 'Critical', 'Medium', 'random_string', '', 'routine', 'URGENT', 'stat'];

        foreach ($invalidPriorities as $invalidPriority) {
            $data = [
                'subject_name' => fake()->name(),
                'subject_dob' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
                'subject_sex' => fake()->randomElement(['M', 'F', 'Other']),
                'subject_phone' => fake()->phoneNumber(),
                'radiology_category_id' => $this->category->id,
                'dicom_file' => $this->dicomFile(),
                'priority' => $invalidPriority,
            ];

            $response = $this->actingAs($this->user)
                ->withSession(['active_branch_id' => $this->branch->id])
                ->post(route('app.ris.orders.store'), $data);

            // Should fail validation and redirect back with errors
            $response->assertSessionHasErrors('priority');

            // Verify no order was created with this invalid priority
            $this->assertDatabaseMissing('ris_orders', [
                'subject_name' => $data['subject_name'],
                'priority' => $invalidPriority,
            ]);
        }

        // Test valid priority values
        $validPriorities = ['Routine', 'Urgent', 'STAT'];

        foreach ($validPriorities as $validPriority) {
            $data = [
                'subject_name' => fake()->name(),
                'subject_dob' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
                'subject_sex' => fake()->randomElement(['M', 'F', 'Other']),
                'subject_phone' => fake()->phoneNumber(),
                'radiology_category_id' => $this->category->id,
                'dicom_file' => $this->dicomFile(),
                'priority' => $validPriority,
            ];

            $response = $this->actingAs($this->user)
                ->withSession(['active_branch_id' => $this->branch->id])
                ->post(route('app.ris.orders.store'), $data);

            // Should succeed and redirect
            $response->assertRedirect();

            // Verify the order was created with the valid priority
            $this->assertDatabaseHas('ris_orders', [
                'subject_name' => $data['subject_name'],
                'priority' => $validPriority,
                'branch_id' => $this->branch->id,
            ]);
        }

        // Run 100 iterations with random valid priorities to ensure consistency
        foreach (range(1, 100) as $_) {
            $validPriority = fake()->randomElement(['Routine', 'Urgent', 'STAT']);

            $data = [
                'subject_name' => fake()->name(),
                'subject_dob' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
                'subject_sex' => fake()->randomElement(['M', 'F', 'Other']),
                'subject_phone' => fake()->phoneNumber(),
                'radiology_category_id' => $this->category->id,
                'dicom_file' => $this->dicomFile(),
                'priority' => $validPriority,
            ];

            $response = $this->actingAs($this->user)
                ->withSession(['active_branch_id' => $this->branch->id])
                ->post(route('app.ris.orders.store'), $data);

            $response->assertRedirect();

            // Verify the order was created with the valid priority
            $this->assertDatabaseHas('ris_orders', [
                'subject_name' => $data['subject_name'],
                'priority' => $validPriority,
            ]);
        }
    }
}
