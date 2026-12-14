<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HmoPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'phone',
        'email',
        'address',
        'hmo_id',
        'enrollment_amount',
        'signup_amount',
        'max_no',
        'is_insurance',
        'is_default',
        'coverage_limit',
        'logo'
    ];

    protected $casts = [
        'is_insurance'    => 'boolean',
        'is_default'      => 'boolean',
        'coverage_limit'  => 'decimal:2',
    ];

    public function hmoGroup()
    {
        return $this->belongsTo(HmoGroup::class, 'hmo_id');
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class, 'plan_id');
    }

    public function scopeInsurance($query)
    {
        return $query->where('is_insurance', true);
    }

    public function isSelfPay(): bool
    {
        // The default plan is always the self-pay plan
        return $this->is_default || !$this->is_insurance;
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
