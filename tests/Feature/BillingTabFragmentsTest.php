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

    public function test_billing_tabs_render_content_in_panes(): void
    {
        $response = $this->act()->get(route('app.billing.index'))
            ->assertOk()
            ->assertSee('Debtors')
            ->assertSee('Creditors')
            ->assertSee('Pro Forma Invoices')
            ->assertSee('Refunds to Approve')
            ->assertSee('insurance-filter-form');

        $response->assertViewHas('proformas');
        $response->assertViewHas('refunds');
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

    public function test_insurance_bills_tab_fragment_has_no_layout_scripts(): void
    {
        $this->bill();

        $this->act()->get(route('app.insurance.bills.tab'))
            ->assertOk()
            ->assertSee('insurance-filter-form')
            ->assertSee('rebindBillsTable')
            ->assertSee('id="bills-results"', false)
            ->assertSee('data-bills-summary')
            ->assertSee('Covered by sponsor')
            ->assertDontSee('assets/js/main.js', false);
    }

    public function test_bills_awaiting_review_tab_fragment_has_no_layout_scripts(): void
    {
        $this->bill(['is_approved' => false]);

        $this->act()->get(route('app.insurance.review.tab'))
            ->assertOk()
            ->assertSee('insurance-filter-form')
            ->assertSee('rebindBillsTable')
            ->assertSee('id="bills-results"', false)
            ->assertSee('data-bills-summary')
            ->assertSee('Covered by sponsor')
            ->assertDontSee('assets/js/main.js', false);
    }

    public function test_authorize_modal_submits_without_tab_refresh(): void
    {
        $bill = $this->bill();

        $this->act()->get(route('app.insurance.authorize', ['billing' => $bill->id]))
            ->assertOk()
            ->assertDontSee('data-refresh=".tab-pane.active .remote-tab-content"', false)
            ->assertDontSee('data-reload', false);
    }

    public function test_refunds_tab_fragment_has_no_layout_scripts(): void
    {
        $this->act()->get(route('app.billing.refunds'))
            ->assertOk()
            ->assertSee('No refund requests pending approval.')
            ->assertDontSee('assets/js/main.js', false);
    }

    public function test_proforma_tab_fragment_lists_outstanding_sponsor_quotations(): void
    {
        $this->bill();

        $this->act()->get(route('app.billing.proformas'))
            ->assertOk()
            ->assertSee('Pro Forma Invoices')
            ->assertSee('NHIS Fragment')
            ->assertSee('View Bills')
            ->assertDontSee('assets/js/main.js', false);
    }

    public function test_proforma_tab_fragment_shows_empty_state_without_outstanding_debt(): void
    {
        $this->act()->get(route('app.billing.proformas'))
            ->assertOk()
            ->assertSee('No pro forma invoices yet.');
    }
}
