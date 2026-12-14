<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PlanLoadAllServicesTest extends TestCase
{
    use RefreshDatabase;

    private function act()
    {
        Permission::firstOrCreate(['name' => 'read-billing', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'read-settings', 'guard_name' => 'web']);
        $branch = Branch::factory()->create(['is_active' => true]);
        $user = User::factory()->create();
        $user->branches()->attach($branch->id);
        $user->givePermissionTo(['read-billing', 'read-settings']);

        return $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);
    }

    public function test_load_all_services_prices_items_at_default_price(): void
    {
        HmoPlan::create([
            'name' => 'Self Pay', 'is_insurance' => false, 'is_default' => true,
        ]);
        $plan = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $lab = LabTest::create([
            'lab_category_id' => LabCategory::create(['name' => 'Haematology'])->id,
            'name' => 'Full Blood Count',
            'price' => 5000,
        ]);

        $this->act()
            ->post(route('app.config.plan-services.load-all'), ['plan_id' => $plan->id])
            ->assertRedirect();

        $item = ServiceItem::where('description', 'Full Blood Count')->firstOrFail();
        $cost = ServiceItemCost::where('service_item_id', $item->id)
            ->where('plan_id', $plan->id)
            ->firstOrFail();

        $this->assertEquals(5000, (float) $cost->price);
        $this->assertTrue((bool) $cost->is_covered);
        $this->assertFalse((bool) $cost->capitated);
        $this->assertEquals(100, (int) $cost->co_pay);
    }

    public function test_load_all_services_covers_standalone_items_and_is_idempotent(): void
    {
        HmoPlan::create([
            'name' => 'Self Pay', 'is_insurance' => false, 'is_default' => true,
        ]);
        $plan = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        ServiceItem::create([
            'description' => 'Standalone Service',
            'category' => 'consultation',
        ]);

        $this->act()
            ->post(route('app.config.plan-services.load-all'), ['plan_id' => $plan->id])
            ->assertRedirect();

        $cost = ServiceItemCost::whereHas(
            'serviceItem',
            fn ($q) => $q->where('description', 'Standalone Service')
        )->where('plan_id', $plan->id)->firstOrFail();

        $this->assertEquals(0, (float) $cost->price);

        // Second run must not duplicate rows or overwrite existing prices
        $cost->update(['price' => 1234]);

        $this->act()
            ->post(route('app.config.plan-services.load-all'), ['plan_id' => $plan->id])
            ->assertRedirect();

        $this->assertEquals(
            1,
            ServiceItemCost::where('plan_id', $plan->id)
                ->whereHas('serviceItem', fn ($q) => $q->where('description', 'Standalone Service'))
                ->count()
        );
        $this->assertEquals(1234, (float) $cost->fresh()->price);
    }

    public function test_add_service_stores_primary_flag(): void
    {
        HmoPlan::create([
            'name' => 'Self Pay', 'is_insurance' => false, 'is_default' => true,
        ]);

        $this->act()->postJson(route('app.config.plan-services.store'), [
            'category'    => 'consultation',
            'description' => 'Secondary Counselling',
            'price'       => 2000,
            'is_primary'  => '0',
        ])->assertOk()->assertJson(['success' => true]);

        $item = ServiceItem::where('description', 'Secondary Counselling')->firstOrFail();
        $this->assertFalse($item->is_primary);

        // Checkbox sends "1" alongside the hidden "0"
        $this->act()->postJson(route('app.config.plan-services.store'), [
            'category'    => 'consultation',
            'description' => 'Primary Counselling',
            'price'       => 3000,
            'is_primary'  => '1',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTrue(
            ServiceItem::where('description', 'Primary Counselling')->firstOrFail()->is_primary
        );
    }

    public function test_add_service_prices_item_onto_selected_plan(): void
    {
        HmoPlan::create([
            'name' => 'Self Pay', 'is_insurance' => false, 'is_default' => true,
        ]);
        $plan = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $this->act()->postJson(route('app.config.plan-services.store'), [
            'category'    => 'consultation',
            'description' => 'Plan Only Service',
            'price'       => 7500,
            'plan_id'     => $plan->id,
        ])->assertOk()->assertJson(['success' => true]);

        $item = ServiceItem::where('description', 'Plan Only Service')->firstOrFail();

        $this->assertEquals(
            7500,
            (float) ServiceItemCost::where('service_item_id', $item->id)
                ->where('plan_id', $plan->id)->firstOrFail()->price
        );
    }

    public function test_detach_removes_service_from_plan_only(): void
    {
        $selfPay = HmoPlan::create([
            'name' => 'Self Pay', 'is_insurance' => false, 'is_default' => true,
        ]);
        $plan = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $item = ServiceItem::create([
            'description' => 'Removable Service',
            'category' => 'consultation',
        ]);

        foreach ([$selfPay->id, $plan->id] as $planId) {
            ServiceItemCost::create([
                'service_item_id' => $item->id,
                'plan_id' => $planId,
                'price' => 1000,
                'co_pay' => 100,
            ]);
        }

        $this->act()->delete(route('app.config.plan-services.detach', $item->id), [
            'plan_id' => $plan->id,
        ])->assertRedirect();

        // Plan row gone, self-pay row and catalogue item remain
        $this->assertNull(
            ServiceItemCost::where('service_item_id', $item->id)->where('plan_id', $plan->id)->first()
        );
        $this->assertNotNull(ServiceItem::find($item->id));
        $this->assertNotNull(
            ServiceItemCost::where('service_item_id', $item->id)->where('plan_id', $selfPay->id)->first()
        );
    }

    public function test_copy_plan_overrides_target_prices_and_filters_by_category(): void
    {
        $source = HmoPlan::create(['name' => 'Source Plan', 'is_insurance' => true]);
        $target = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $itemA = ServiceItem::create(['description' => 'Svc A', 'category' => 'lab']);
        $itemB = ServiceItem::create(['description' => 'Svc B', 'category' => 'radiology']);

        ServiceItemCost::create([
            'service_item_id' => $itemA->id, 'plan_id' => $source->id,
            'price' => 1000, 'co_pay' => 80, 'is_covered' => true,
        ]);
        ServiceItemCost::create([
            'service_item_id' => $itemB->id, 'plan_id' => $source->id,
            'price' => 2000, 'co_pay' => 90, 'is_covered' => true,
        ]);
        // Target already prices Svc A differently — must be overridden
        ServiceItemCost::create([
            'service_item_id' => $itemA->id, 'plan_id' => $target->id,
            'price' => 9999, 'co_pay' => 50,
        ]);

        // Copy only the lab category with a co-pay override
        $this->act()->post(route('app.settings.plans.copy', $source->id), [
            'target_plan_id' => $target->id,
            'categories'     => ['lab'],
            'co_pay'         => 25,
        ])->assertRedirect();

        $costA = ServiceItemCost::where('service_item_id', $itemA->id)->where('plan_id', $target->id)->firstOrFail();
        $this->assertEquals(1000, (float) $costA->price);   // overridden from 9999
        $this->assertEquals(25, (int) $costA->co_pay);      // co-pay override applied

        // Radiology item was filtered out — no row created on target
        $this->assertNull(
            ServiceItemCost::where('service_item_id', $itemB->id)->where('plan_id', $target->id)->first()
        );

        // No new plan was created
        $this->assertEquals(2, HmoPlan::count());
    }

    public function test_copy_plan_without_filters_copies_all_and_keeps_source_copay(): void
    {
        $source = HmoPlan::create(['name' => 'Source Plan', 'is_insurance' => true]);
        $target = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $item = ServiceItem::create(['description' => 'Svc', 'category' => 'lab']);
        ServiceItemCost::create([
            'service_item_id' => $item->id, 'plan_id' => $source->id,
            'price' => 1500, 'co_pay' => 60, 'is_covered' => true,
        ]);

        $this->act()->post(route('app.settings.plans.copy', $source->id), [
            'target_plan_id' => $target->id,
        ])->assertRedirect();

        $cost = ServiceItemCost::where('service_item_id', $item->id)->where('plan_id', $target->id)->firstOrFail();
        $this->assertEquals(1500, (float) $cost->price);
        $this->assertEquals(60, (int) $cost->co_pay);
    }

    public function test_plan_services_index_only_lists_items_priced_on_the_plan(): void
    {
        $plan = HmoPlan::create(['name' => 'Target Plan', 'is_insurance' => true]);

        $onPlan = ServiceItem::create(['description' => 'On Plan Svc', 'category' => 'lab']);
        ServiceItemCost::create([
            'service_item_id' => $onPlan->id, 'plan_id' => $plan->id,
            'price' => 1000, 'co_pay' => 100,
        ]);

        // Catalogue item with no cost row on this plan must not appear
        ServiceItem::create(['description' => 'Off Plan Svc', 'category' => 'lab']);

        $this->act()
            ->get(route('app.config.plan-services.index', ['plan_id' => $plan->id]))
            ->assertOk()
            ->assertSee('On Plan Svc')
            ->assertDontSee('Off Plan Svc');
    }
}
