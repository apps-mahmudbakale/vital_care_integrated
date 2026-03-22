<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Models\RadiologistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisRadiologistAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-supervisor', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 6: Radiologist assignment updates status
    public function test_radiologist_assignment_updates_status(): void
    {
        // Create a supervisor user with the required role
        $supervisor = User::factory()->create();
        $supervisor->assignRole('radiology-supervisor');

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        \App\Models\BranchSettings::factory()->create([
            'branch_id' => $branch->id,
            'ris_mode_enabled' => true,
        ]);
        $supervisor->branches()->attach($branch->id);

        // Create 100 Pending orders and assign radiologists to each
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'Pending',
                'radiologist_profile_id' => null,
            ]);

            // Create a radiologist
            $radiologist = RadiologistProfile::factory()->create();

            // Assign the radiologist to the order
            $response = $this->actingAs($supervisor)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.orders.assign', $order), [
                    'radiologist_profile_id' => $radiologist->id,
                ]);

            // Verify the order was updated
            $order->refresh();
            $this->assertEquals('Assigned', $order->status, 'Expected order status to be Assigned after assignment');
            $this->assertEquals($radiologist->id, $order->radiologist_profile_id, 'Expected radiologist_profile_id to be set');
        }
    }
}
