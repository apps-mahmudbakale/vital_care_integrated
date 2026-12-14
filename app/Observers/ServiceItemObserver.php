<?php

namespace App\Observers;

use App\Models\HmoPlan;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Database\Eloquent\Model;

/**
 * Auto-registers any new service model into service_items + service_item_costs
 * for the default (self-pay) plan. Runs on every `created` event so no Livewire
 * manager, importer, seeder or console command needs to be touched individually.
 *
 * Category map mirrors ServiceItemBackfillSeeder.
 */
class ServiceItemObserver
{
    private static array $categoryMap = [
        \App\Models\LabTest::class              => 'lab',
        \App\Models\Drug::class                 => 'pharmacy',
        \App\Models\RadiologyTest::class        => 'radiology',
        \App\Models\Procedure::class            => 'procedures',
        \App\Models\Consumable::class           => 'consumables',
        \App\Models\Bed::class                  => 'bed',
        \App\Models\Specialty::class            => 'consultation',
        \App\Models\Dialysis::class             => 'dialysis',
        \App\Models\DentalProcedure::class      => 'dental',
        \App\Models\OphthalmologyProcedure::class => 'ophthalmology',
    ];

    public function created(Model $model): void
    {
        $this->sync($model);
    }

    public function updated(Model $model): void
    {
        // Keep the description in sync when the model's name changes
        $item = ServiceItem::where('serviceable_type', $model->getMorphClass())
            ->where('serviceable_id', $model->getKey())
            ->first();

        if ($item && isset($model->name) && $item->description !== $model->name) {
            $item->update(['description' => $model->name]);
        }
    }

    // ── Internal ─────────────────────────────────────────────────────────

    private function sync(Model $model): void
    {
        $category = self::$categoryMap[$model::class] ?? null;

        if (!$category) {
            return;
        }

        // 1. Ensure the ServiceItem catalogue entry exists
        $item = ServiceItem::firstOrCreate(
            [
                'serviceable_type' => $model->getMorphClass(),
                'serviceable_id'   => $model->getKey(),
            ],
            [
                'description' => $model->name ?? 'Unknown',
                'category'    => $category,
            ]
        );

        // 2. Ensure a ServiceItemCost row exists for the default plan
        $plan = $this->defaultPlan();

        if (!$plan) {
            return; // No default plan yet (e.g. very first migration run)
        }

        ServiceItemCost::firstOrCreate(
            [
                'service_item_id' => $item->id,
                'plan_id'         => $plan->id,
            ],
            [
                'price'      => (float) ($model->price ?? 0),
                'co_pay'     => 100,   // patient pays full price by default
                'is_covered' => true,
                'capitated'  => false,
            ]
        );
    }

    /**
     * Always resolve fresh — the default plan is created during install and
     * never cached so we don't risk returning a stale null.
     */
    private function defaultPlan(): ?HmoPlan
    {
        return HmoPlan::where('is_default', true)->first()
            ?? HmoPlan::where('is_insurance', false)->orderBy('id')->first();
    }
}
