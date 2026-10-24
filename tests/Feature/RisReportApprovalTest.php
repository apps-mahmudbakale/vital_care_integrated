<?php

namespace Tests\Feature;

use App\Models\RadiologistProfile;
use App\Models\RisOrder;
use App\Models\RisReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisReportApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiology-supervisor', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 12: Approval records approver, timestamp, and completes order
    public function test_approval_records_approver_timestamp_and_completes_order(): void
    {
        // Create a supervisor user
        $supervisor = User::factory()->create();
        $supervisor->assignRole('radiology-supervisor');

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
        $supervisor->branches()->attach($branch->id);
        $radiologist->branches()->attach($branch->id);

        // Approve 100 reports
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
            $this->actingAs($radiologist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.store', $order), [
                    'findings' => 'Test findings for order '.$_,
                ]);

            // Get the report
            $report = RisReport::where('ris_order_id', $order->id)->first();

            // Approve the report
            $response = $this->actingAs($supervisor)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.approve', $report));

            // Verify the approval succeeded
            $this->assertTrue($response->status() < 400, 'Expected approval to succeed');

            // Verify the report was updated
            $report->refresh();
            $this->assertTrue($report->is_approved, 'Expected report to be approved');
            $this->assertEquals($supervisor->id, $report->approved_by, 'Expected approved_by to be set to supervisor');
            $this->assertNotNull($report->approved_at, 'Expected approved_at to be set');

            // Verify the order status transitioned to Completed
            $order->refresh();
            $this->assertEquals('Completed', $order->status, 'Expected order status to be Completed');
        }
    }
}
