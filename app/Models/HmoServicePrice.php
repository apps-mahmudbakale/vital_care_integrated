<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HmoServicePrice extends Model
{
    protected $fillable = [
        'hmo_plan_id',
        'service_id',
        'service_type',
        'price'
    ];

    public function hmoPlan()
    {
        return $this->belongsTo(HmoPlan::class);
    }

    public function service()
    {
        return $this->morphTo();
    }
}
