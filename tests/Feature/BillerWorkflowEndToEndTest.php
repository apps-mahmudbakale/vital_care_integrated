<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\SponsorPayment;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The full biller journey across every screen, in the order the money moves:
 * biller holds a line for review -> authorises it -> sponsor is invoiced ->
 * sponsor pays -> patient is discharged -> certificate prints.
 */
class BillerWorkflowEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private User $biller;
    private Branch $branch;
    private HmoPlan $plan;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->biller = User::factory()->create();
        $this->biller->branches()->attach($this->branch->id);
        Permission::firstOrCreate(['name' => 'read-billing', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'read-admission', 'guard_name' => 'web']);
        $this->biller->givePermissionTo(['read-billing', 'read-admission']);

        $this->plan = HmoPlan::factory()->create(['name' => 'NHIS', 'code' => 'NHIS']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function act(?User $user = null)
    {
        return $this->actingAs($user ?? $this->biller)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_bill_flows_from_review_to_sponsor_payment_to_certificate(): void
    {
        // 1. A lab charge lands unapproved: the sponsor must not see it yet.
        $bill = Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'plan_id' => $this->plan->id,
            'branch_id' => $this->branch->id,
            'is_insurance_bill' => true,
            'is_approved' => false,
            'service' => 'laboratory:Full Blood Count',
            'bill_ref' => 'LAB-001',
            'gross_amount' => 4000,
            'covered_amount' => 3000,
            'payable_amount' => 1000,
            'amount' => 1000,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act()->get(route('app.insurance.bills'))->assertOk()->assertDontSee('LAB-001');
        $this->act()->get(route('app.insurance.reviews'))->assertOk()->assertSee('LAB-001');

        // 2. The biller authorises it with a sponsor reference.
        $this->act()->postJson(route('app.insurance.authorize.store', $bill), [
            'authorization_number' => 'AUTH-77',
        ])->assertOk();

        $bill->refresh();
        $this->assertTrue($bill->is_approved);
        $this->assertSame('AUTH-77', $bill->auth_code);

        $this->act()->get(route('app.insurance.bills'))->assertOk()->assertSee('LAB-001');

        // 3. The sponsor is invoiced for the covered share.
        $this->act()->postJson(route('app.billing.sponsors.invoices.store', $this->plan))->assertOk();

        $invoice = Invoice::first();
        $this->assertSame('draft', $invoice->status);
        $this->assertEquals(3000, (float) $invoice->total);

        $this->act()->postJson(route('app.billing.sponsors.invoices.issue', $invoice))->assertOk();
        $this->assertSame('issued', $invoice->fresh()->status);

        // 4. The sponsor pays in full; the bill is only partly settled because of the co-pay.
        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), [
            'amount' => 3000,
            'invoice_id' => $invoice->id,
            'reference' => 'CHQ-9',
        ])->assertOk();

        $payment = SponsorPayment::first();
        $receipt = $this->act()->get(route('app.billing.sponsors.payment.receipt', [$this->plan, $payment]));
        $receipt->assertOk()->assertSee('Full Blood Count');

        $this->assertEquals(3000, (float) $payment->allocated_amount);
        $this->assertSame(Billing::STATUS_PARTIALLY_PAID, $bill->fresh()->status);
        $this->assertEquals(1000, $bill->fresh()->outstanding());

        // Debtors now hide the plan because it is clear of sponsor debt.
        $response = $this->act()->get(route('app.insurance.debtors'));
        $response->assertOk()->assertSee('No insurance debtors found.');
        $this->assertCount(0, $response->viewData('debtorSummary'));

        // 5. The patient pays their co-pay; the bill closes.
        app(\App\Services\Billing\BillingService::class)->settle($bill->fresh(), 1000, 'Cash', [
            'user_id' => $this->biller->id,
        ]);

        $this->assertSame(Billing::STATUS_PAID, $bill->fresh()->status);

        // 6. Admit, then discharge with no balance: the certificate is allowed.
        $ward = Ward::create(['name' => 'General']);
        $bed = Bed::create(['ward_id' => $ward->id, 'name' => 'G-01', 'price' => 0, 'status' => 'occupied']);

        $admission = Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => $ward->id,
            'bed_id' => $bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->subDays(2),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered',
            'settlement' => 'bill',
        ])->assertOk();

        $this->act()->get(route('app.admissions.certificate', $admission))
            ->assertOk()
            ->assertSee('CLEARED');
    }

    public function test_certificate_stays_blocked_until_the_patient_co_pay_is_honoured(): void
    {
        $admission = Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => null,
            'bed_id' => null,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->subDay(),
            'branch_id' => $this->branch->id,
        ]);

        $bill = Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'plan_id' => $this->plan->id,
            'admission_id' => $admission->id,
            'branch_id' => $this->branch->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'bill_ref' => 'LAB-002',
            'gross_amount' => 2000,
            'covered_amount' => 1500,
            'payable_amount' => 500,
            'amount' => 500,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act()->postJson(route('app.billing.sponsors.payment.store', $this->plan), ['amount' => 1500])->assertOk();

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered',
            'settlement' => 'bill',
        ])->assertOk();

        // The sponsor paid, but the patient's 500 co-pay is still open.
        $this->act()->get(route('app.admissions.certificate', $admission))
            ->assertStatus(409)
            ->assertSee('still outstanding');
    }

    public function test_admin_waiver_unblocks_the_certificate(): void
    {
        $admin = User::factory()->create();
        $admin->branches()->attach($this->branch->id);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole('admin');
        $admin->givePermissionTo(['read-billing', 'read-admission']);

        $admission = Admission::create([
            'patient_id' => $this->patient->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->subDay(),
            'branch_id' => $this->branch->id,
        ]);

        Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'branch_id' => $this->branch->id,
            'admission_id' => $admission->id,
            'gross_amount' => 2500,
            'payable_amount' => 2500,
            'amount' => 2500,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act($admin)->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'lama',
            'settlement' => 'waive',
            'settlement_waiver_reason' => 'Absconded before payment',
        ])->assertOk();

        $this->act($admin)->get(route('app.admissions.certificate', $admission))
            ->assertOk()
            ->assertSee('Absconded before payment');
    }
}
