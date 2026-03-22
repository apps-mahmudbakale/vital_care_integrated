<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Models\RadiologistEarning;
use App\Models\RadiologistProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisEarningCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 11: Earning created on report submission
    public function test_earning_created_on_report_submission(): void
    {
        // Create a radiologist user
        $radiologist = User::factory()->create();
        $radiologist->assignRole('radiologist');
        $radiologistProfile = RadiologistProfile::factory()->create(['user_id' => $radiologist->id, 'is_active' => true]);

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        $radiologist->branches()->attach($branch->id);

        // Submit valid findings 100 times
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'Pending',
                'radiologist_profile_id' => $radiologistProfile->id,
            ]);

            // Set a rate for the radiologist
            $rate = 150;
            $radiologistProfile->rates()->create([
                'radiology_category_id' => $order->test->radiology_category_id,
                'rate' => $rate,
            ]);

            // Submit findings
            $response = $this->actingAs($radiologist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.store', $order), [
                    'findings' => 'Test findings for order ' . $_,
                ]);

            // Verify the submission succeeded
            $this->assertTrue($response->status() < 400, 'Expected findings submission to succeed');

            // Verify a RadiologistEarning was created
            $earnings = RadiologistEarning::where('radiologist_profile_id', $radiologistProfile->id)
                ->where('ris_report_id', '!=', null)
                ->latest()
                ->first();

            $this->assertNotNull($earnings, 'Expected RadiologistEarning to be created');
            $this->assertEquals($rate, $earnings->amount, 'Expected earning amount to match the category rate');
            $this->assertEquals('pending', $earnings->status, 'Expected earning status to be pending');
        }
    }
}
