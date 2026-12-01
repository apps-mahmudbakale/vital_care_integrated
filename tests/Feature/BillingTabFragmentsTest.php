<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BillingTabFragmentsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private HmoPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
        Permission::firstOrCreate(['name' => 'read-billing', 'guard_name' => 'web']);
        $this->staff->givePermissionTo('read-billing');

        $this->plan = HmoPlan::factory()->create(['name' => 'NHIS Fragment']);
    }

    private function act()
    {
        return $this->actingAs($this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    private function bill(): Billing
    {
        $user = User::factory()->create();
        $patient = Patient::factory()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        return Billing::factory()->create([
            'user_id' => $patient->id,
            'payer_id' => $patient->id,
            'branch_id' => $this->branch->id,
            'plan_id' => $this->plan->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'gross_amount' => 1000,
            'covered_amount' => 800,
            'payable_amount' => 200,
            'amount' => 200,
        ]);
    }

    public function test_billing_tabs_point_to_layout_free_fragments(): void
    {
        $response = $this->act()->get(route('app.billing.index'))
            ->assertOk()
            ->assertSee(route('app.insurance.debtors.tab'), false)
            ->assertSee(route('app.insurance.bills.tab', ['mode' => 'review']), false)
            ->assertSee(route('app.billing.refunds'), false);

        $urls = $response->viewData('billingTabUrls');

        $this->assertSame(route('app.insurance.debtors.tab'), $urls['insurance-debtors']);
        $this->assertSame(route('app.billing.refunds'), $urls['refunds']);
    }

    public function test_insurance_debtors_tab_fragment_has_no_layout_scripts(): void
    {
        $this->bill();

        $this->act()->get(route('app.insurance.debtors.tab'))
            ->assertOk()
            ->assertSee('data-debtors-summary')
            ->assertSee('Filter By Insurance Plan')
            ->assertSee('Fee For Service')
            ->assertSee(route('app.billing.new-payment', ['plan_id' => $this->plan->id]), false)
            ->assertDontSee('assets/js/main.js', false);
    }

    public function test_bills_tab_fragments_have_no_layout_scripts(): void
    {
        $this->bill();

        foreach (['review', 'insurance'] as $mode) {
            $this->act()->get(route('app.insurance.bills.tab', ['mode' => $mode]))
                ->assertOk()
                ->assertSee('insurance-filter-form')
                ->assertSee('rebindBillsTable')
                ->assertSee('id="bills-results"', false)
                ->assertSee('data-bills-summary')
                ->assertSee('Covered by sponsor')
                ->assertDontSee('assets/js/main.js', false);
        }
    }

    public function test_authorize_modal_refreshes_the_active_billing_tab(): void
    {
        $bill = $this->bill();

        $this->act()->get(route('app.insurance.authorize', ['billing' => $bill->id]))
            ->assertOk()
            ->assertSee('data-refresh=".tab-pane.active .remote-tab-content"', false)
            ->assertDontSee('data-reload', false);
    }

    public function test_refunds_tab_fragment_has_no_layout_scripts(): void
    {
        $this->act()->get(route('app.billing.refunds'))
            ->assertOk()
            ->assertSee('No refund requests pending approval.')
            ->assertDontSee('assets/js/main.js', false);
    }
}
