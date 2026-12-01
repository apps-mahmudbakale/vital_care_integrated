<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\CashPoint;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SponsorPayment;
use App\Models\SponsorPaymentAllocation;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\Billing\BillQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private PaymentMethod $method;
    private CashPoint $cashPoint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
        $this->method = PaymentMethod::create(['name' => 'Cash']);
        $this->cashPoint = CashPoint::create(['name' => 'Main Cash Point']);
    }

    private function act()
    {
        return $this->actingAs($this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    private function patient(): Patient
    {
        $user = User::factory()->create([
            'firstname' => 'Payment',
            'lastname' => 'Patient',
        ]);

        return Patient::factory()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    private function bill(Patient $patient, float $payable, ?HmoPlan $plan = null): Billing
    {
        return Billing::factory()->create([
            'user_id' => $patient->id,
            'payer_id' => $patient->id,
            'branch_id' => $this->branch->id,
            'plan_id' => $plan?->id,
            'is_insurance_bill' => (bool) $plan,
            'is_approved' => true,
            'service' => 'laboratory:Full Blood Count',
            'gross_amount' => $payable,
            'covered_amount' => $plan ? $payable : 0,
            'payable_amount' => $plan ? 0 : $payable,
            'amount' => $plan ? 0 : $payable,
            'status' => Billing::STATUS_UNPAID,
        ]);
    }

    public function test_new_payment_button_opens_the_cynox_style_modal(): void
    {
        $this->act()->get(route('app.billing.index'))
            ->assertOk()
            ->assertSee(route('app.billing.new-payment'), false);

        $plan = HmoPlan::factory()->create(['name' => 'NHIS New Payment']);

        $response = $this->act()->get(route('app.billing.new-payment', ['plan_id' => $plan->id]))
            ->assertOk()
            ->assertSee("Patient's Payment", false)
            ->assertSee('Fee For Service')
            ->assertSee('name="patient_id"', false)
            ->assertSee('name="plan_id"', false)
            ->assertSee('name="is_capitation"', false)
            ->assertSee($plan->name)
            ->assertSee('Receive Fee For Service');

        $this->assertSame('plan', $response->viewData('activeTab'));
        $this->assertSame($plan->id, $response->viewData('selectedPlanId'));
    }

    public function test_fee_for_service_from_new_payment_funds_the_plan_and_balances_bills(): void
    {
        $plan = HmoPlan::factory()->create(['name' => 'NHIS']);
        $patient = $this->patient();
        $bill = $this->bill($patient, 500, $plan);

        $this->act()->postJson(route('app.billing.new-payment.store'), [
            'plan_id' => $plan->id,
            'amount' => 800,
            'payment_method_id' => $this->method->id,
            'cashpoint_id' => $this->cashPoint->id,
            'reference' => 'CHQ-NEW-001',
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('redirect', route('app.billing.sponsors.payment.receipt', [$plan->id, SponsorPayment::first()->id]));

        $payment = SponsorPayment::first();
        $this->assertEquals(800, (float) $payment->amount);
        $this->assertEquals(500, (float) $payment->allocated_amount);
        $this->assertSame($this->method->id, $payment->payment_method_id);
        $this->assertSame($this->cashPoint->id, $payment->cashpoint_id);
        $this->assertSame('CHQ-NEW-001', $payment->reference);

        $this->assertSame(1, SponsorPaymentAllocation::count());
        $this->assertEquals(500, (float) SponsorPaymentAllocation::first()->amount);
        $this->assertSame($bill->id, SponsorPaymentAllocation::first()->billing_id);
        $this->assertSame(Billing::STATUS_PAID, $bill->fresh()->status);

        $summary = $this->app->make(BillQueryService::class)->planSummary($plan->id);
        $this->assertEquals(-300, $summary[0]['balance']);
    }

    public function test_capitation_from_new_payment_stays_in_the_plan_wallet(): void
    {
        $plan = HmoPlan::factory()->create(['name' => 'Capitated Plan']);
        $patient = $this->patient();
        $bill = $this->bill($patient, 500, $plan);

        $this->act()->postJson(route('app.billing.new-payment.store'), [
            'plan_id' => $plan->id,
            'amount' => 600,
            'payment_method_id' => $this->method->id,
            'cashpoint_id' => $this->cashPoint->id,
            'is_capitation' => 1,
        ])->assertOk();

        $this->assertSame(0, SponsorPaymentAllocation::count());
        $this->assertSame(Billing::STATUS_UNPAID, $bill->fresh()->status);

        $summary = $this->app->make(BillQueryService::class)->planSummary($plan->id);
        $this->assertEquals(-100, $summary[0]['balance']);
    }

    public function test_patient_payment_settles_bills_and_credits_the_wallet_surplus(): void
    {
        $patient = $this->patient();
        $bill = $this->bill($patient, 500);

        $this->act()->postJson(route('app.billing.new-payment.store'), [
            'patient_id' => $patient->id,
            'amount' => 700,
            'payment_method_id' => $this->method->id,
            'cashpoint_id' => $this->cashPoint->id,
            'reference' => 'RCPT-001',
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success');

        $this->assertEquals(500, (float) Payment::where('billing_id', $bill->id)->sum('paying_amount'));
        $this->assertSame(Billing::STATUS_PAID, $bill->fresh()->status);
        $this->assertEquals(200, (float) Wallet::where('patient_id', $patient->id)->first()->balance);
        $this->assertDatabaseHas('wallet_transaction', [
            'wallet_id' => Wallet::where('patient_id', $patient->id)->first()->id,
            'transaction_type' => 'credit',
            'transaction_amount' => 200,
        ]);
    }
}
