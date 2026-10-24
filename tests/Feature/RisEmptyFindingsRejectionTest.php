<?php

namespace Tests\Feature;

use App\Models\RadiologistProfile;
use App\Models\RisOrder;
use App\Models\RisReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisEmptyFindingsRejectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);
    }

    // Feature: standalone-ris, Property 10: Empty findings rejected
    public function test_empty_findings_rejected(): void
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

        // Test whitespace-only findings
        $whitespaceInputs = [' ', '   ', "\t", "\n", "  \t  \n  "];

        foreach ($whitespaceInputs as $input) {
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

            // Submit whitespace-only findings
            $response = $this->actingAs($radiologist)
                ->withSession(['active_branch_id' => $branch->id])
                ->post(route('app.ris.reports.store', $order), [
                    'findings' => $input,
                ]);

            // Verify the submission was rejected
            $response->assertSessionHasErrors('findings');

            // Verify no RisReport was created
            $reports = RisReport::where('ris_order_id', $order->id)->get();
            $this->assertEquals(0, $reports->count(), 'Expected no RisReport to be created for whitespace-only findings');
        }
    }
}
