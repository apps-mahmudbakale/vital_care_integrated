<?php

namespace Tests\Feature;

use App\Models\RadiologistProfile;
use App\Models\RisOrder;
use App\Models\RisReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisReportCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 9: Report creation on findings submission
    public function test_report_creation_on_findings_submission(): void
    {
        // Create a radiologist user
        $radiologist = User::factory()->create();
        $radiologist->assignRole('radiologist');
        $radiologistProfile = RadiologistProfile::factory()->create(['user_id' => $radiologist->id, 'is_active' => true]);

        // Create a branch and set it as active
        $branch = \App\Models\Branch::factory()->create();
        \App\Models\BranchSettings::factory()->create([
            'branch_id' => $branch->id,
            'ris_mode_enabled' => true,
        ]);
        $radiologist->branches()->attach($branch->id);

        // Submit valid findings 100 times
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => 'Pending',
                'radiologist_profile_id' => $radiologistProfile->id,
            ]);

            // Set a rate for the radiologist
            $radiologistProfile->categoryRates()->create([
                'radiology_category_id' => $order->radiology_category_id,
                'rate_per_report' => 100,
            ]);

            // Submit findings
            $response = $this->actingAs($radiologist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.store', $order), [
                    'findings' => 'Test findings for order '.$_,
                ]);

            // Verify the submission succeeded
            $this->assertTrue($response->status() < 400, 'Expected findings submission to succeed');

            // Verify exactly one RisReport was created
            $reports = RisReport::where('ris_order_id', $order->id)->get();
            $this->assertEquals(1, $reports->count(), 'Expected exactly one RisReport to be created');

            // Verify order status transitioned to Reported
            $order->refresh();
            $this->assertEquals('Reported', $order->status, 'Expected order status to be Reported');
        }
    }
}
