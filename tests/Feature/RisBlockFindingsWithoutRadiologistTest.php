<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Models\RadiologistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisBlockFindingsWithoutRadiologistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 7: Findings blocked without assigned radiologist
    public function test_findings_blocked_without_assigned_radiologist(): void
    {
        // Create a radiologist user
        $radiologist = User::factory()->create();
        $radiologist->assignRole('radiologist');
        $radiologistProfile = RadiologistProfile::factory()->create(['user_id' => $radiologist->id, 'is_active' => true]);

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        $radiologist->branches()->attach($branch->id);

        // Attempt to submit findings on 100 orders without assigned radiologist
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'Pending',
                'radiologist_profile_id' => null, // No radiologist assigned
            ]);

            // Attempt to submit findings
            $response = $this->actingAs($radiologist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.store', $order), [
                    'findings' => 'Test findings',
                ]);

            // Verify the submission was rejected
            $this->assertEquals(403, $response->status(), 'Expected 403 when submitting findings without assigned radiologist');
        }
    }
}
