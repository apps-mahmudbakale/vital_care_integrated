<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
