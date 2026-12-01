<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InsuranceBillingScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private HmoPlan $hmo;
    private HmoPlan $other;
    private Patient $patient;
    private int $branchId;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::factory()->create(['is_active' => true]);
        $this->branchId = $branch->id;

        $this->user = User::factory()->create();
        $this->user->branches()->attach($branch->id);
        Permission::firstOrCreate(['name' => 'read-billing', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'read-admission', 'guard_name' => 'web']);
        $this->user->givePermissionTo(['read-billing', 'read-admission']);

        $this->hmo = HmoPlan::factory()->create(['name' => 'NHIS', 'code' => 'NHIS']);
        $this->other = HmoPlan::factory()->create(['name' => 'Hygeia', 'code' => 'HYG']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branchId]);
    }

    private function bill(array $attrs = []): Billing
    {
        return Billing::factory()->create(array_merge([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'plan_id' => $this->hmo->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'service' => 'laboratory:Full Blood Count',
            'bill_ref' => 'REF-' . uniqid(),
            'branch_id' => $this->branchId,
        ], $attrs));
    }

    private function act()
    {
        return $this->actingAs($this->user)->withSession(['active_branch_id' => $this->user->branches()->first()->id]);
    }

    public function test_insurance_bills_page_lists_approved_unsettled_bills_only(): void
    {
        $shown = $this->bill();

        $this->bill(['is_approved' => false]);
        $this->bill(['status' => Billing::STATUS_PAID]);

        $response = $this->act()->get(route('app.insurance.bills'));
        $response->assertOk()
            ->assertSee('Insurance Bills')
            ->assertSee('Full Blood Count')
            ->assertSee($this->patient->hospital_no);

        $this->assertSame(1, $response->viewData('billings')->total());
        $this->assertTrue($response->viewData('billings')->first()->is($shown));
    }

    public function test_awaiting_review_page_lists_unapproved_bills(): void
    {
        $pending = $this->bill(['is_approved' => false]);
        $this->bill();

        $response = $this->act()->get(route('app.insurance.reviews'));

        $response->assertOk()->assertSee('Awaiting Review');
        $this->assertSame(1, $response->viewData('billings')->total());
        $this->assertTrue($response->viewData('billings')->first()->is($pending));
    }

    public function test_filters_apply_by_plan_and_search(): void
    {
        $this->bill();
        $this->bill(['plan_id' => $this->other->id, 'service' => 'pharmacy:Paracetamol']);

        $byPlan = $this->act()->get(route('app.insurance.bills', ['plan_id' => $this->other->id]));
        $byPlan->assertOk();
        $this->assertSame(1, $byPlan->viewData('billings')->total());
        $this->assertStringContainsString('Paracetamol', $byPlan->viewData('billings')->first()->service);

        $bySearch = $this->act()->get(route('app.insurance.bills', ['search' => 'Paracetamol']));
        $this->assertSame(1, $bySearch->viewData('billings')->total());

        $byCategory = $this->act()->get(route('app.insurance.bills', ['category' => 'laboratory']));
        $this->assertSame(1, $byCategory->viewData('billings')->total());
        $this->assertStringContainsString('Full Blood Count', $byCategory->viewData('billings')->first()->service);
    }

    public function test_fragment_returns_only_results_region(): void
    {
        $this->bill();

        $response = $this->act()->getJson(route('app.insurance.bills.fragment', ['mode' => 'insurance']));

        $response->assertOk()
            ->assertSee('id="bills-results"', false)
            ->assertDontSee('id="insurance-filter-form"', false);
    }

    public function test_bulk_approve_clears_review_queue(): void
    {
        $a = $this->bill(['is_approved' => false]);
        $b = $this->bill(['is_approved' => false]);

        $this->act()->postJson(route('app.insurance.bulk'), [
            'action' => 'approve',
            'billing_ids' => [$a->id, $b->id],
        ])->assertOk()->assertJsonPath('notify.type', 'success');

        $this->assertTrue($a->fresh()->is_approved);
        $this->assertTrue($b->fresh()->is_approved);
    }

    public function test_transfer_moves_bill_to_new_plan_and_writes_off_difference(): void
    {
        $bill = $this->bill(['gross_amount' => 1000, 'covered_amount' => 1000, 'payable_amount' => 0, 'amount' => 0]);

        $this->act()->postJson(route('app.insurance.transfer', $bill), [
            'payer_id' => $this->other->id,
            'amount' => 700,
            'authorization_number' => 'AUTH-77',
        ])->assertOk();

        $bill->refresh();
        $this->assertSame($this->other->id, $bill->plan_id);
        $this->assertEquals(700, (float) $bill->covered_amount);
        $this->assertEquals(300, (float) $bill->payable_amount);
        $this->assertTrue($bill->is_transferred);
        $this->assertSame('AUTH-77', $bill->auth_code);
    }

    public function test_transfer_with_full_cover_leaves_patient_paid(): void
    {
        $bill = $this->bill(['gross_amount' => 500, 'covered_amount' => 0, 'payable_amount' => 500, 'amount' => 500]);

        $this->act()->postJson(route('app.insurance.transfer', $bill), [
            'payer_id' => $this->other->id,
            'amount' => 500,
        ])->assertOk();

        $bill->refresh();
        $this->assertEquals(0, (float) $bill->payable_amount);
        $this->assertSame(Billing::STATUS_PAID, $bill->status);
    }

    public function test_transfer_amount_cannot_exceed_gross(): void
    {
        $bill = $this->bill(['gross_amount' => 200, 'covered_amount' => 200, 'payable_amount' => 0]);

        $this->act()->postJson(route('app.insurance.transfer', $bill), [
            'payer_id' => $this->other->id,
            'amount' => 900,
        ])->assertOk();

        $bill->refresh();
        $this->assertEquals(200, (float) $bill->covered_amount);
        $this->assertEquals(0, (float) $bill->payable_amount);
    }

    public function test_authorise_sets_review_flag(): void
    {
        $bill = $this->bill(['is_approved' => false]);

        $this->act()->postJson(route('app.insurance.authorize.store', $bill), [
            'authorization_number' => 'AUTH-9',
            'review' => 0,
        ])->assertOk();

        $this->assertTrue($bill->fresh()->is_approved);
        $this->assertSame('AUTH-9', $bill->fresh()->auth_code);
    }

    public function test_cancel_voids_the_bill_with_reason(): void
    {
        $bill = $this->bill();

        $this->act()->postJson(route('app.insurance.cancel', $bill), ['reason' => 'Duplicate'])
            ->assertOk();

        $bill->refresh();
        $this->assertSame(Billing::STATUS_VOID, $bill->status);
        $this->assertSame('Duplicate', $bill->cancelled_reason);
    }

    public function test_cancelled_bill_cannot_be_authorised(): void
    {
        $bill = $this->bill(['status' => Billing::STATUS_VOID, 'is_approved' => false]);

        $this->act()->postJson(route('app.insurance.authorize.store', $bill), [])
            ->assertStatus(422);
    }

    public function test_debtors_page_shows_balance_per_plan(): void
    {
        $this->bill(['covered_amount' => 800, 'payable_amount' => 200, 'gross_amount' => 1000]);

        $response = $this->act()->get(route('app.insurance.debtors'));

        $response->assertOk()
            ->assertSee('Insurance Debtors')
            ->assertSee('NHIS')
            ->assertSee('800.00')
            ->assertSee('Fee For Service')
            ->assertSee(route('app.billing.new-payment', ['plan_id' => $this->hmo->id]), false);
    }

    public function test_patient_fragment_lists_only_that_patients_bills(): void
    {
        $mine = $this->bill();
        $otherPatient = Patient::factory()->create(['branch_id' => $this->branchId]);
        $this->bill(['user_id' => $otherPatient->user_id, 'payer_id' => $otherPatient->user_id]);

        $response = $this->act()->get(route('app.insurance.bills.fragment', ['patient_id' => $this->patient->user_id]));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('billings')->total());
        $this->assertTrue($response->viewData('billings')->first()->is($mine));
    }

    public function test_date_filter_limits_results(): void
    {
        Carbon::setTestNow(now()->subDays(10));
        $old = $this->bill();
        Carbon::setTestNow();

        $recent = $this->bill();

        $response = $this->act()->get(route('app.insurance.bills', [
            'start' => now()->subDays(2)->toDateString(),
            'stop' => now()->toDateString(),
        ]));

        $total = $response->viewData('billings')->total();
        $this->assertSame(1, $total);
        $this->assertTrue($response->viewData('billings')->first()->is($recent));
    }

    public function test_unauthenticated_user_is_redirected(): void
    {
        $this->get(route('app.insurance.bills'))->assertRedirect(route('login'));
    }
}
