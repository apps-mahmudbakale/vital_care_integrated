<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HmoPlan extends Model
{
    protected $fillable = [
        'name',
        'hmo_id',
        'enrollment_amount',
        'signup_amount',
        'max_no',
        'is_insurance',
        'logo'
    ];

    public function hmoGroup()
    {
        return $this->belongsTo(HmoGroup::class, 'hmo_id');
    }

    public function servicePrices()
    {
        return $this->hasMany(HmoServicePrice::class);
    }

    public function patients()
    {
        return $this->hasMany(Patient::class, 'hmo_plan_id');
    }

    public function serviceItemCosts(): HasMany
    {
        return $this->hasMany(ServiceItemCost::class, 'plan_id');
    }

    public function serviceItems(): BelongsToMany
    {
        return $this->belongsToMany(ServiceItem::class, 'service_item_costs', 'plan_id', 'service_item_id')
            ->withPivot('price', 'co_pay', 'capitated', 'theatre', 'anaesthesia', 'surgeon', 'follow_up', 'other')
            ->withTimestamps();
    }
}
