<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ServiceItem extends Model
{
    protected $fillable = [
        'description',
        'category',
        'is_primary',
        'serviceable_type',
        'serviceable_id',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function serviceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ServiceItemCost::class);
    }

    public function planCosts(): HasMany
    {
        return $this->hasMany(ServiceItemCost::class);
    }

    public function priceForPlan(HmoPlan|int $plan): ?ServiceItemCost
    {
        return ServiceItemCost::lookup($this, $plan);
    }
}
