<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceItemCost extends Model
{
    protected $fillable = [
        'service_item_id',
        'plan_id',
        'price',
        'follow_up',
        'theatre',
        'anaesthesia',
        'surgeon',
        'other',
        'co_pay',
        'capitated',
        'is_covered',
    ];

    protected $casts = [
        'capitated'   => 'boolean',
        'is_covered'  => 'boolean',
        'co_pay'      => 'integer',
        'price'       => 'decimal:2',
        'follow_up'   => 'decimal:2',
        'theatre'     => 'decimal:2',
        'anaesthesia' => 'decimal:2',
        'surgeon'     => 'decimal:2',
        'other'       => 'decimal:2',
    ];

    public function serviceItem(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(HmoPlan::class, 'plan_id');
    }

    /**
     * Return the plan's tariff line only when the plan covers the service, else null.
     */
    public static function coveredFor(ServiceItem|int $item, HmoPlan|int|null $plan): ?self
    {
        if (!$plan) {
            return null;
        }

        $itemId = $item instanceof ServiceItem ? $item->id : $item;
        $planId = $plan instanceof HmoPlan ? $plan->id : $plan;

        return self::where('service_item_id', $itemId)
            ->where('plan_id', $planId)
            ->where('is_covered', true)
            ->first();
    }

    public static function lookup(ServiceItem $item, HmoPlan|int $plan): self
    {
        $planId = $plan instanceof HmoPlan ? $plan->id : $plan;

        // Step 1: exact match
        $cost = self::where('service_item_id', $item->id)
            ->where('plan_id', $planId)
            ->first();

        if ($cost) {
            return $cost;
        }

        // Step 2: fall back to self-pay plan
        $selfPay = HmoPlan::where('is_default', true)->first()
            ?? HmoPlan::where('is_insurance', false)->orderBy('id')->first();

        if ($selfPay) {
            $cost = self::where('service_item_id', $item->id)
                ->where('plan_id', $selfPay->id)
                ->first();

            if ($cost) {
                return $cost;
            }
        }

        // Step 3: return new unsaved instance with serviceable base price
        $instance = new self();
        $instance->price       = $item->serviceable?->price ?? 0;
        $instance->follow_up   = 0;
        $instance->theatre     = 0;
        $instance->anaesthesia = 0;
        $instance->surgeon     = 0;
        $instance->other       = 0;
        $instance->co_pay      = 100;
        $instance->capitated   = false;
        $instance->is_covered  = false;

        return $instance;
    }
}
