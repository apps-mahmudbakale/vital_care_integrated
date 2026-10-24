<?php

namespace Tests\Feature;

use App\Models\RadiologistEarning;
use App\Models\RadiologistProfile;
use App\Models\RisOrder;
use App\Models\RisReport;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisEarningCreationTest extends TestCase
{
    use RefreshDatabase;

    private User $radiologist;

    private RadiologistProfile $profile;

    private $branch;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::create(['name' => 'radiologist', 'guard_name' => 'web']);

        $this->radiologist = User::factory()->create();
        $this->radiologist->assignRole('radiologist');
        $this->profile = RadiologistProfile::factory()->create([
            'user_id' => $this->radiologist->id,
            'is_active' => true,
        ]);

        $this->branch = \App\Models\Branch::factory()->create();
        \App\Models\BranchSettings::factory()->create([
            'branch_id' => $this->branch->id,
            'ris_mode_enabled' => true,
        ]);
        $this->radiologist->branches()->attach($this->branch->id);
    }

    private function submit(RisOrder $order, string $findings = 'Findings for the study.')
    {
        return $this->actingAs($this->radiologist)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->from(route('app.ris.reports.create', $order))
            ->post(route('app.ris.reports.store', $order), [
                'findings' => $findings,
            ]);
    }

    private function makeOrder(): RisOrder
    {
        return RisOrder::factory()->create([
            'branch_id' => $this->branch->id,
            'status' => 'Pending',
            'radiologist_profile_id' => $this->profile->id,
        ]);
    }

    // Feature: standalone-ris, Property 11: Earning created on report submission
    public function test_earning_uses_category_rate_when_set(): void
    {
        $order = $this->makeOrder();

        $this->profile->categoryRates()->create([
            'radiology_category_id' => $order->radiology_category_id,
            'rate_per_report' => 150,
        ]);

        $this->submit($order)->assertRedirect(route('app.ris.orders.show', $order));

        $earning = RadiologistEarning::where('ris_report_id', RisReport::where('ris_order_id', $order->id)->value('id'))->firstOrFail();

        $this->assertEquals(150, $earning->amount);
        $this->assertEquals('pending', $earning->status);
        $this->assertEquals($this->profile->id, $earning->radiologist_profile_id);
    }

    public function test_category_rate_overrides_default_rate(): void
    {
        $this->profile->update(['rate_per_report' => 90]);
        $order = $this->makeOrder();

        $this->profile->categoryRates()->create([
            'radiology_category_id' => $order->radiology_category_id,
            'rate_per_report' => 150,
        ]);

        $this->submit($order);

        $earning = RadiologistEarning::firstOrFail();
        $this->assertEquals(150, $earning->amount, 'Category rate must win over the default rate.');
    }

    public function test_default_rate_is_used_when_category_has_no_rate(): void
    {
        $this->profile->update(['rate_per_report' => 75]);
        $order = $this->makeOrder();

        $this->submit($order);

        $earning = RadiologistEarning::firstOrFail();
        $this->assertEquals(75, $earning->amount, 'Unpriced modalities must fall back to the default rate.');
    }

    public function test_report_is_blocked_when_no_rate_is_configured(): void
    {
        $order = $this->makeOrder();

        $this->profile->update(['rate_per_report' => null]);

        $response = $this->submit($order);

        $response->assertSessionHasErrors('findings');
        $this->assertSame(0, RisReport::where('ris_order_id', $order->id)->count(), 'No report may be created without a rate.');
        $this->assertSame(0, RadiologistEarning::count(), 'No earning may be created without a rate.');
        $this->assertSame('Pending', $order->fresh()->status, 'Order must stay Pending when the report is blocked.');
    }

    public function test_zero_default_rate_is_treated_as_unrated(): void
    {
        $order = $this->makeOrder();
        $this->profile->update(['rate_per_report' => 0]);

        $this->submit($order)->assertSessionHasErrors('findings');

        $this->assertSame(0, RadiologistEarning::count());
    }

    public function test_resubmitting_the_same_study_does_not_create_a_second_earning(): void
    {
        $this->profile->update(['rate_per_report' => 60]);
        $order = $this->makeOrder();

        $this->submit($order)->assertSessionHasNoErrors();

        $this->submit($order, 'A second, different submission.')
            ->assertSessionHasErrors('findings');

        $this->assertSame(1, RisReport::where('ris_order_id', $order->id)->count());
        $this->assertSame(1, RadiologistEarning::count(), 'A study must never earn twice.');
    }

    public function test_one_earning_is_recorded_per_reported_study(): void
    {
        $this->profile->update(['rate_per_report' => 60]);

        foreach (range(1, 5) as $n) {
            $this->submit($this->makeOrder(), "Findings for study {$n}")->assertSessionHasNoErrors();
        }

        $this->assertSame(5, RadiologistEarning::count());
        $this->assertEquals(5 * 60, (float) RadiologistEarning::where('status', 'pending')->sum('amount'));
    }

    public function test_database_rejects_a_second_earning_for_the_same_report(): void
    {
        $this->profile->update(['rate_per_report' => 60]);
        $order = $this->makeOrder();

        $this->submit($order);
        $report = RisReport::where('ris_order_id', $order->id)->firstOrFail();

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/unique|constraint/i');

        RadiologistEarning::create([
            'radiologist_profile_id' => $this->profile->id,
            'ris_report_id' => $report->id,
            'amount' => 60,
            'status' => 'pending',
        ]);
    }
}
