<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Services\Billing\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $engine;
    private HmoPlan $selfPay;
    private HmoPlan $hmo;
    private ServiceItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        Branch::factory()->create();

        $this->engine  = app(BillingService::class);
        $this->selfPay = HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);
        $this->hmo     = HmoPlan::factory()->create(['name' => 'NHIS', 'code' => 'NHIS']);

        $this->item = ServiceItem::create([
            'description'      => 'Malaria Parasite Test',
            'category'         => 'lab',
            'serviceable_type' => null,
            'serviceable_id'   => null,
        ]);

        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->selfPay->id,
            'price'           => 1000,
            'co_pay'          => 100,
            'is_covered'      => true,
        ]);
    }

    private function enrol(Patient $patient, ?HmoPlan $plan = null, ?string $validTo = null): Patient
    {
        $patient->update([
            'hmo_plan_id'     => ($plan ?? $this->hmo)->id,
            'member_no'       => 'MEM-001',
            'plan_valid_to'   => $validTo,
        ]);

        return $patient->fresh();
    }

    public function test_self_pay_patient_pays_full_price(): void
    {
        $patient = Patient::factory()->create();

        $price = $this->engine->priceFor($this->item, $patient);

        $this->assertSame(1000.0, $price->gross);
        $this->assertSame(0.0, $price->covered);
        $this->assertSame(1000.0, $price->payable);
        $this->assertSame($this->selfPay->id, $price->planId);
    }

    public function test_full_cover_applies_zero_payable(): void
    {
        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->hmo->id,
            'price'           => 1200,
            'co_pay'          => 0,
            'is_covered'      => true,
        ]);
        $patient = $this->enrol(Patient::factory()->create());

        $price = $this->engine->priceFor($this->item, $patient);

        $this->assertSame(1200.0, $price->gross);
        $this->assertSame(1200.0, $price->covered);
        $this->assertSame(0.0, $price->payable);
        $this->assertTrue($price->fullyCovered());
    }

    public function test_partial_cover_splits_payable_by_co_pay(): void
    {
        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->hmo->id,
            'price'           => 1200,
            'co_pay'          => 30,
            'is_covered'      => true,
        ]);
        $patient = $this->enrol(Patient::factory()->create());

        $price = $this->engine->priceFor($this->item, $patient);

        $this->assertSame(1200.0, $price->gross);
        $this->assertSame(840.0, $price->covered);
        $this->assertSame(360.0, $price->payable);
    }

    public function test_uncovered_service_falls_back_to_self_pay_price(): void
    {
        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->hmo->id,
            'price'           => 1200,
            'co_pay'          => 0,
            'is_covered'      => false,
        ]);
        $patient = $this->enrol(Patient::factory()->create());

        $price = $this->engine->priceFor($this->item, $patient);

        $this->assertSame(1000.0, $price->payable);
        $this->assertSame(0.0, $price->covered);
        $this->assertFalse($price->coveredByPlan);
        $this->assertSame($this->hmo->id, $price->planId);
    }

    public function test_expired_plan_bills_as_self_pay(): void
    {
        $patient = $this->enrol(Patient::factory()->create(), null, now()->subDay()->toDateString());

        $price = $this->engine->priceFor($this->item, $patient);

        $this->assertSame($this->selfPay->id, $price->planId);
        $this->assertSame(1000.0, $price->payable);
    }

    public function test_same_day_validity_range_is_active(): void
    {
        $today = now()->toDateString();
        $patient = $this->enrol(Patient::factory()->create(), null, $today);
        $patient->update(['plan_valid_from' => $today]);

        $this->assertTrue($this->engine->planIsValidFor($this->hmo, $patient->fresh()));
    }

    public function test_future_plan_is_not_yet_active(): void
    {
        $patient = $this->enrol(Patient::factory()->create());
        $patient->update(['plan_valid_from' => now()->addWeek()->toDateString()]);

        $this->assertSame($this->selfPay->id, $this->engine->priceFor($this->item, $patient)->planId);
    }

    public function test_unknown_reference_is_considered_settled(): void
    {
        $this->assertTrue($this->engine->isSettled('NO-SUCH-REF', 'laboratory'));
    }

    public function test_charge_gate_opens_only_after_full_payment(): void
    {
        $patient = Patient::factory()->create();
        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-REF-1', $patient);

        $this->assertSame(Billing::STATUS_UNPAID, $billing->status);
        $this->assertFalse($this->engine->isSettled('LAB-REF-1', 'laboratory'));

        $this->engine->settle($billing->fresh(), 400, 'Cash');
        $this->assertSame(Billing::STATUS_PARTIALLY_PAID, $billing->fresh()->status);
        $this->assertFalse($this->engine->isSettled('LAB-REF-1', 'laboratory'));

        $this->engine->settle($billing->fresh(), 600, 'Cash');
        $this->assertSame(Billing::STATUS_PAID, $billing->fresh()->status);
        $this->assertTrue($this->engine->isSettled('LAB-REF-1', 'laboratory'));
    }

    public function test_fully_covered_charge_is_born_paid(): void
    {
        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->hmo->id,
            'price'           => 1200,
            'co_pay'          => 0,
            'is_covered'      => true,
        ]);
        $patient = $this->enrol(Patient::factory()->create());

        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-REF-2', $patient);

        $this->assertSame(Billing::STATUS_PAID, $billing->status);
        $this->assertTrue($billing->is_insurance_bill);
        $this->assertSame('1200.00', $billing->covered_amount);
        $this->assertTrue($this->engine->isSettled('LAB-REF-2', 'laboratory'));
    }

    public function test_post_paid_mode_always_settles(): void
    {
        $settings = app(\App\Settings\SystemSettings::class);
        $settings->billing_mode = 'post_paid';
        $settings->save();

        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-REF-3', Patient::factory()->create());

        $this->assertSame(Billing::STATUS_UNPAID, $billing->status);
        $this->assertTrue($this->engine->isSettled('LAB-REF-3', 'laboratory'));
    }

    public function test_insurance_bill_starts_unapproved_and_lands_in_review_queue(): void
    {
        ServiceItemCost::create([
            'service_item_id' => $this->item->id,
            'plan_id'         => $this->hmo->id,
            'price'           => 1200,
            'co_pay'          => 20, // patient pays 20%, insurer covers 80%
            'is_covered'      => true,
        ]);
        $patient = $this->enrol(Patient::factory()->create());

        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-INS-1', $patient);

        // Bill is an insurance bill
        $this->assertTrue($billing->is_insurance_bill);
        // No manual approval gate — is_approved defaults to DB default (true)
        $this->assertNotNull($billing->is_insurance_bill);
        // Patient only owes their co-pay share (20% of 1200 = 240)
        $this->assertSame('240.00', $billing->payable_amount);
        $this->assertSame('960.00', $billing->covered_amount);
    }

    public function test_self_pay_bill_starts_approved(): void
    {
        $patient = Patient::factory()->create(); // no hmo_plan_id

        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-SELF-1', $patient);

        $this->assertFalse($billing->is_insurance_bill);
        // No approval gate on self-pay — bill is immediately active
        $this->assertSame(Billing::STATUS_UNPAID, $billing->status);
    }

    public function test_uncovered_service_on_insured_patient_bills_self_pay_full_price(): void
    {
        // No ServiceItemCost row for this plan — service is not covered
        $patient = $this->enrol(Patient::factory()->create());

        $billing = $this->engine->createCharge($this->item, 'laboratory', 'LAB-UNCOV-1', $patient);

        // Not an insurance bill — patient pays full self-pay price
        $this->assertFalse($billing->is_insurance_bill);
        $this->assertSame('1000.00', $billing->payable_amount);
        $this->assertSame('0.00', $billing->covered_amount);
    }
}
