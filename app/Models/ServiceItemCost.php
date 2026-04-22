<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    ];

    protected $casts = [
        'capitated'   => 'boolean',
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
        $selfPay = HmoPlan::where('is_insurance', false)->orderBy('id')->first();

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

        return $instance;
    }
}
