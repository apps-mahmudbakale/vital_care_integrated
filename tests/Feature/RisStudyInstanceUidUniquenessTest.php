<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisStudyInstanceUidUniquenessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-supervisor', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 8: StudyInstanceUID uniqueness
    public function test_study_instance_uid_uniqueness(): void
    {
        // Create a supervisor user
        $supervisor = User::factory()->create();
        $supervisor->assignRole('radiology-supervisor');

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        $supervisor->branches()->attach($branch->id);

        // Create two orders
        $order1 = RisOrder::factory()->create(['branch_id' => $branch->id]);
        $order2 = RisOrder::factory()->create(['branch_id' => $branch->id]);

        // Store a UID on the first order
        $uid = 'TEST-UID-' . uniqid();
        $response1 = $this->actingAs($supervisor)
            ->withSession(['active_branch_id' => $branch->id])
            ->post(route('app.ris.orders.store-study-uid', $order1), [
                'study_instance_uid' => $uid,
            ]);

        $this->assertTrue($response1->status() < 400, 'Expected first UID storage to succeed');

        // Attempt to store the same UID on the second order
        $response2 = $this->actingAs($supervisor)
            ->withSession(['active_branch_id' => $branch->id])
            ->post(route('app.ris.orders.store-study-uid', $order2), [
                'study_instance_uid' => $uid,
            ]);

        // Verify the second submission was rejected
        $this->assertTrue($response2->status() >= 400, 'Expected second UID storage to fail due to uniqueness constraint');
    }
}
