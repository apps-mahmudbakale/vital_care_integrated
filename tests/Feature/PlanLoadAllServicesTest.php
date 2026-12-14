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
        $branch = Branch::factory()->create(['is_active' => true]);
        $user = User::factory()->create();
        $user->branches()->attach($branch->id);
        $user->givePermissionTo('read-billing');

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
}
