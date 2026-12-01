<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\SponsorPayment;
use App\Models\SponsorPaymentAllocation;
use App\Models\User;
use App\Services\Billing\SponsorSettlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SponsorSettlementTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private Branch $branch;
    private HmoPlan $plan;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
        Permission::firstOrCreate(['name' => 'read-billing', 'guard_name' => 'web']);
        $this->staff->givePermissionTo('read-billing');

        $this->plan = HmoPlan::factory()->create(['name' => 'NHIS']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function bill(float $covered, array $attrs = []): Billing
    {
        return Billing::factory()->create(array_merge([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'plan_id' => $this->plan->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'branch_id' => $this->branch->id,
            'service' => 'laboratory:Full Blood Count',
            'gross_amount' => 1000,
            'covered_amount' => $covered,
            'payable_amount' => 1000 - $covered,
            'amount' => 1000 - $covered,
        ], $attrs));
    }

    private function fullCoverBill(float $covered, array $attrs = []): Billing
    {
        return $this->bill($covered, array_merge(['payable_amount' => 0, 'amount' => 0], $attrs));
    }

    private function act()
    {
        return $this->actingAs($this->staff)->withSession(['active_branch_id' => $this->branch->id]);
    }

    private function service(): SponsorSettlementService
    {
        return $this->app->make(SponsorSettlementService::class);
    }

    public function test_statements_page_lists_plans_with_balances(): void
    {
        $this->bill(800);

        $this->act()->get(route('app.billing.sponsors'))
            ->assertOk()
            ->assertSee('NHIS')
            ->assertSee('Fee For Service')
            ->assertSee('800.00');
    }

    public function test_creating_a_draft_invoice_attaches_unbilled_bills(): void
    {
        $this->bill(500);
        $this->bill(300);

        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan), [])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success');

        $invoice = Invoice::first();
        $this->assertSame('draft', $invoice->status);
        $this->assertEquals(800, (float) $invoice->total);
        $this->assertSame(2, $invoice->lines()->count());
    }

    public function test_unapproved_bills_are_not_invoiced(): void
    {
        $this->bill(500, ['is_approved' => false]);
        $this->bill(500);

        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertOk();

        $this->assertSame(1, Invoice::first()->lines()->count());
    }

    public function test_bills_with_no_covered_share_are_not_invoiced(): void
    {
        $this->bill(0);
        $this->bill(500);

        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertOk();

        $this->assertSame(1, Invoice::first()->lines()->count());
    }

    public function test_creating_an_invoice_with_nothing_to_bill_fails(): void
    {
        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertStatus(422);

        $this->assertSame(0, Invoice::count());
    }

    public function test_removing_and_adding_bills_on_a_draft(): void
    {
        $first = $this->bill(500);
        $second = $this->bill(400);

        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertOk();
        $invoice = Invoice::first();
        $this->assertSame(2, $invoice->lines()->count());

        $this->act()->postJson(route('app.billing.sponsors.invoices.remove', [$this->plan, $invoice, $second->id]))
            ->assertOk();
        $this->assertEquals(500, (float) $invoice->fresh()->total);
        $this->assertNull($second->fresh()->invoiceLines()->first());

        $this->act()->postJson(route('app.billing.sponsors.invoices.add', [$this->plan, $invoice]), [
            'billing_ids' => [$second->id],
        ])->assertOk();

        $this->assertEquals(900, (float) $invoice->fresh()->total);
        $this->assertSame(2, $invoice->fresh()->lines()->count());
    }

    public function test_issued_invoice_cannot_be_edited(): void
    {
        $this->bill(500);

        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertOk();
        $invoice = Invoice::first();

        $this->act()->postJson(route('app.billing.sponsors.invoices.issue', $invoice))->assertOk();
        $this->assertSame('issued', $invoice->fresh()->status);

        $this->act()->postJson(route('app.billing.sponsors.invoices.remove', [$this->plan, $invoice, 999]))
            ->assertStatus(422);
    }

    public function test_issuing_an_empty_invoice_is_rejected(): void
    {
        $invoice = Invoice::create([
            'number' => Invoice::nextNumber(),
            'plan_id' => $this->plan->id,
            'invoice_date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $this->act()->postJson(route('app.billing.sponsors.invoices.issue', $invoice))->assertStatus(422);
        $this->assertSame('draft', $invoice->fresh()->status);
    }

    public function test_issued_bills_leave_the_unbilled_pool(): void
    {
        $this->bill(500);

        $this->service()->createInvoice($this->plan, null, null);

        $this->assertSame(0, $this->service()->unbilledLines($this->plan)->count());
    }

    public function test_fee_for_service_payment_allocates_across_oldest_bills(): void
    {
        $older = $this->fullCoverBill(600);
        $newer = $this->fullCoverBill(600, ['created_at' => now()->addMinute()]);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), [
            'amount' => 800,
            'reference' => 'CHQ-001',
        ])->assertOk();

        $payment = SponsorPayment::first();
        $this->assertEquals(800, (float) $payment->amount);
        $this->assertEquals(800, (float) $payment->allocated_amount);

        $allocations = SponsorPaymentAllocation::orderBy('id')->get();
        $this->assertCount(2, $allocations);
        $this->assertSame($older->id, $allocations[0]->billing_id);
        $this->assertEquals(600, (float) $allocations[0]->amount);
        $this->assertEquals(200, (float) $allocations[1]->amount);

        $this->assertSame(Billing::STATUS_PAID, $older->fresh()->status);
        $this->assertSame(Billing::STATUS_UNPAID, $newer->fresh()->status);
        $this->assertEquals(400, $this->service()->sponsorOwes($newer->fresh()));
    }

    public function test_payment_fully_settling_bills_marks_them_paid(): void
    {
        $bill = $this->fullCoverBill(700);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 700])->assertOk();

        $this->assertSame(Billing::STATUS_PAID, $bill->fresh()->status);
    }

    public function test_payment_beyond_the_sponsor_share_is_capped(): void
    {
        $bill = $this->bill(600);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 5000])->assertOk();

        $payment = SponsorPayment::first();
        $this->assertEquals(5000, (float) $payment->amount);
        $this->assertEquals(600, (float) $payment->allocated_amount);

        // The sponsor share is settled; the patient's 400 share keeps the bill open.
        $this->assertSame(Billing::STATUS_PARTIALLY_PAID, $bill->fresh()->status);

        // The plan is now in credit: the balance is not clamped to zero.
        $summary = $this->app->make(\App\Services\Billing\BillQueryService::class)->planSummary($this->plan->id);
        $this->assertEquals(-4400, $summary[0]['balance']);
    }

    public function test_capitation_payment_is_not_allocated_to_bills(): void
    {
        $bill = $this->fullCoverBill(500);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), [
            'amount' => 5000,
            'is_capitation' => 1,
        ])->assertOk();

        $payment = SponsorPayment::first();
        $this->assertTrue($payment->is_capitation);
        $this->assertEquals(5000, (float) $payment->allocated_amount);
        $this->assertSame(0, SponsorPaymentAllocation::count());
        $this->assertSame(Billing::STATUS_UNPAID, $bill->fresh()->status);

        // Capitation has no bill allocations but still clears the plan's debt (cynox parity).
        $summary = $this->app->make(\App\Services\Billing\BillQueryService::class)->planSummary($this->plan->id);
        $this->assertEquals(5000, $summary[0]['paid']);
        $this->assertEquals(-4500, $summary[0]['balance']);
    }

    public function test_payment_against_an_invoice_only_allocates_that_invoice(): void
    {
        $invoiced = $this->fullCoverBill(300);
        $loose = $this->fullCoverBill(300, ['created_at' => now()->toDateString()]);

        $invoice = $this->service()->createInvoice($this->plan, null, null);
        $this->assertSame(2, $invoice->lines()->count());

        $this->service()->removeBill($invoice, $loose->id);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), [
            'amount' => 300,
            'invoice_id' => $invoice->id,
        ])->assertOk();

        $this->assertSame(Billing::STATUS_PAID, $invoiced->fresh()->status);
        $this->assertSame(Billing::STATUS_UNPAID, $loose->fresh()->status);
    }

    public function test_payment_rejects_zero_amount(): void
    {
        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 0])
            ->assertStatus(422);

        $this->assertSame(0, SponsorPayment::count());
    }

    public function test_payment_receipt_renders_allocations(): void
    {
        $this->fullCoverBill(300);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 300])->assertOk();
        $payment = SponsorPayment::first();

        $this->act()->get(route('app.billing.sponsors.payment.receipt', [$this->plan, $payment]))
            ->assertOk()
            ->assertSee('Full Blood Count')
            ->assertSee('300.00');
    }

    public function test_receipt_is_scoped_to_its_plan(): void
    {
        $this->fullCoverBill(300);
        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 300])->assertOk();
        $payment = SponsorPayment::first();
        $other = HmoPlan::factory()->create(['name' => 'Hygeia']);

        $this->act()->get(route('app.billing.sponsors.payment.receipt', [$other, $payment]))->assertNotFound();
    }

    public function test_void_bills_do_not_add_to_the_plan_balance(): void
    {
        $this->bill(800);
        $this->bill(200, ['status' => Billing::STATUS_VOID]);

        $summary = $this->app->make(\App\Services\Billing\BillQueryService::class)->planSummary($this->plan->id);

        $this->assertSame(1, $summary[0]['bills']);
        $this->assertEquals(800, $summary[0]['covered']);
        $this->assertEquals(800, $summary[0]['balance']);
    }

    public function test_debtor_page_lists_only_plans_still_in_debt(): void
    {
        $this->bill(800);

        $response = $this->act()->get(route('app.insurance.debtors'));
        $this->assertCount(1, $response->viewData('debtorSummary'));

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 800])
            ->assertOk();

        $response = $this->act()->get(route('app.insurance.debtors'));
        $this->assertCount(0, $response->viewData('debtorSummary'));
    }

    public function test_sponsor_balance_drops_after_payment(): void
    {
        $this->fullCoverBill(1000);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 400])->assertOk();

        $this->act()->get(route('app.insurance.debtors'))->assertOk()->assertSee('NHIS');

        $after = $this->app->make(\App\Services\Billing\BillQueryService::class)->planSummary($this->plan->id)[0];
        $this->assertEquals(400, $after['paid']);
        $this->assertEquals(600, $after['balance']);
    }

    public function test_statements_page_requires_billing_permission(): void
    {
        $outsider = User::factory()->create();
        $outsider->branches()->attach($this->branch->id);

        $this->actingAs($outsider)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->get(route('app.billing.sponsors'))
            ->assertForbidden();
    }
}
