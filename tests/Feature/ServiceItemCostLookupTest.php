<?php

namespace Tests\Feature;

use App\Models\HmoPlan;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property test for ServiceItemCost::lookup() fallback chain.
 *
 * Validates: Requirements 3.2, 3.3, 3.4
 *
 * **Property 2: Fallback completeness** — lookup() never returns null;
 * always returns a usable object with a `price` attribute, regardless of
 * which fallback path is taken.
 */
class ServiceItemCostLookupTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** Create a LabTest with a known price and its associated ServiceItem. */
    private function makeLabTestWithServiceItem(float $price): array
    {
        $category = LabCategory::create(['name' => 'Test Category ' . uniqid()]);
        $labTest   = LabTest::create([
            'lab_category_id' => $category->id,
            'name'            => 'Test ' . uniqid(),
            'price'           => $price,
        ]);

        // LabTest::booted() auto-creates the ServiceItem; retrieve it.
        $serviceItem = $labTest->serviceItem()->first();

        return [$labTest, $serviceItem];
    }

    /** Create an insurance HmoPlan (not the self-pay fallback). */
    private function makeInsurancePlan(): HmoPlan
    {
        return HmoPlan::create([
            'name'         => 'Insurance Plan ' . uniqid(),
            'is_insurance' => true,
        ]);
    }

    /** Create (or retrieve) the self-pay plan. */
    private function makeSelfPayPlan(): HmoPlan
    {
        return HmoPlan::create([
            'name'         => 'Self Pay ' . uniqid(),
            'is_insurance' => false,
        ]);
    }

    // -----------------------------------------------------------------------
    // Scenario 1 — Exact plan match
    // -----------------------------------------------------------------------

    /**
     * Property 2 / Scenario 1: When an exact ServiceItemCost record exists for
     * the given item + plan, lookup() returns that record (never null, has price).
     *
     * Validates: Requirements 3.2
     */
    public function test_lookup_returns_exact_plan_record_when_it_exists(): void
    {
        // Exercise with 20 random price values to act as a property sweep.
        foreach (range(1, 20) as $_) {
            $price = (float) random_int(100, 99999) / 100;

            [$labTest, $serviceItem] = $this->makeLabTestWithServiceItem($price);
            $plan = $this->makeInsurancePlan();

            $cost = ServiceItemCost::create([
                'service_item_id' => $serviceItem->id,
                'plan_id'         => $plan->id,
                'price'           => $price,
                'co_pay'          => 80,
                'capitated'       => false,
            ]);

            $result = ServiceItemCost::lookup($serviceItem, $plan);

            // Must never be null
            $this->assertNotNull($result, "lookup() returned null for exact match (price={$price})");

            // Must have a price attribute
            $this->assertTrue(
                property_exists($result, 'price') || isset($result->price),
                'Result has no price attribute'
            );

            // Must be the exact record
            $this->assertNotNull($result->id, 'Expected a persisted record for exact match');
            $this->assertEquals($cost->id, $result->id, "Expected exact cost record (price={$price})");
        }
    }

    // -----------------------------------------------------------------------
    // Scenario 2 — Self-pay fallback
    // -----------------------------------------------------------------------

    /**
     * Property 2 / Scenario 2: When no exact match exists but a self-pay cost
     * record exists, lookup() returns the self-pay record (never null, has price).
     *
     * Validates: Requirements 3.3
     */
    public function test_lookup_falls_back_to_self_pay_when_no_exact_match(): void
    {
        // lookup() resolves the self-pay plan as: HmoPlan where is_insurance=false, lowest id.
        // We create one canonical self-pay plan and reuse it across all iterations so
        // lookup() always resolves to the same plan.
        $selfPayPlan = $this->makeSelfPayPlan();

        foreach (range(1, 20) as $_) {
            $selfPayPrice = (float) random_int(100, 99999) / 100;

            [$labTest, $serviceItem] = $this->makeLabTestWithServiceItem($selfPayPrice);
            $insurancePlan = $this->makeInsurancePlan();

            // Only create a cost for the self-pay plan — no exact match for insurancePlan.
            $selfPayCost = ServiceItemCost::create([
                'service_item_id' => $serviceItem->id,
                'plan_id'         => $selfPayPlan->id,
                'price'           => $selfPayPrice,
                'co_pay'          => 100,
                'capitated'       => false,
            ]);

            $result = ServiceItemCost::lookup($serviceItem, $insurancePlan);

            // Must never be null
            $this->assertNotNull($result, "lookup() returned null for self-pay fallback (price={$selfPayPrice})");

            // Must have a price attribute
            $this->assertTrue(
                property_exists($result, 'price') || isset($result->price),
                'Result has no price attribute'
            );

            // Must be the self-pay record
            $this->assertNotNull($result->id, 'Expected a persisted self-pay record');
            $this->assertEquals(
                $selfPayCost->id,
                $result->id,
                "Expected self-pay cost record (price={$selfPayPrice})"
            );
        }
    }

    // -----------------------------------------------------------------------
    // Scenario 3 — New unsaved instance fallback
    // -----------------------------------------------------------------------

    /**
     * Property 2 / Scenario 3: When neither an exact match nor a self-pay cost
     * record exists, lookup() returns a new unsaved ServiceItemCost instance
     * populated with the serviceable's base price (never null, has price).
     *
     * Validates: Requirements 3.4
     */
    public function test_lookup_returns_new_unsaved_instance_with_serviceable_price_when_no_records_exist(): void
    {
        foreach (range(1, 20) as $_) {
            $basePrice = (float) random_int(0, 99999) / 100;

            [$labTest, $serviceItem] = $this->makeLabTestWithServiceItem($basePrice);
            $insurancePlan = $this->makeInsurancePlan();

            // No ServiceItemCost records exist at all for this item.

            $result = ServiceItemCost::lookup($serviceItem, $insurancePlan);

            // Must never be null
            $this->assertNotNull($result, "lookup() returned null for unsaved-instance fallback (price={$basePrice})");

            // Must have a price attribute
            $this->assertTrue(
                property_exists($result, 'price') || isset($result->price),
                'Result has no price attribute'
            );

            // Must be unsaved (no id)
            $this->assertNull($result->id, 'Expected an unsaved instance (id should be null)');

            // Price must match the serviceable's base price
            $this->assertEquals(
                number_format($basePrice, 2, '.', ''),
                number_format((float) $result->price, 2, '.', ''),
                "Expected price={$basePrice} from serviceable, got {$result->price}"
            );
        }
    }

    // -----------------------------------------------------------------------
    // Scenario 3b — Serviceable with no price (null → 0)
    // -----------------------------------------------------------------------

    /**
     * Property 2 / Scenario 3b: When neither record exists and the serviceable
     * has no price, lookup() returns a new unsaved instance with price = 0.
     *
     * Validates: Requirements 3.4
     */
    public function test_lookup_returns_zero_price_when_serviceable_has_no_price_and_no_records_exist(): void
    {
        // Create a ServiceItem with no serviceable (nullable serviceable_type/id).
        $serviceItem = ServiceItem::create([
            'description'      => 'Standalone item',
            'category'         => 'lab',
            'serviceable_type' => null,
            'serviceable_id'   => null,
        ]);

        $insurancePlan = $this->makeInsurancePlan();

        $result = ServiceItemCost::lookup($serviceItem, $insurancePlan);

        $this->assertNotNull($result, 'lookup() returned null for null-serviceable fallback');
        $this->assertNull($result->id, 'Expected an unsaved instance');
        $this->assertEquals('0.00', number_format((float) $result->price, 2, '.', ''), 'Expected price=0 when serviceable is null');
    }

    // -----------------------------------------------------------------------
    // Scenario — lookup() accepts plan ID integer (Req 3.5)
    // -----------------------------------------------------------------------

    /**
     * lookup() accepts an integer plan ID as well as an HmoPlan instance.
     *
     * Validates: Requirements 3.5
     */
    public function test_lookup_accepts_integer_plan_id(): void
    {
        $price = 250.00;
        [$labTest, $serviceItem] = $this->makeLabTestWithServiceItem($price);
        $plan = $this->makeInsurancePlan();

        ServiceItemCost::create([
            'service_item_id' => $serviceItem->id,
            'plan_id'         => $plan->id,
            'price'           => $price,
            'co_pay'          => 100,
            'capitated'       => false,
        ]);

        // Pass integer instead of HmoPlan instance
        $result = ServiceItemCost::lookup($serviceItem, $plan->id);

        $this->assertNotNull($result);
        $this->assertNotNull($result->id);
        $this->assertEquals($plan->id, $result->plan_id);
    }
}
