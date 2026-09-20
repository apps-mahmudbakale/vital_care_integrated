<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HmoServicePrice extends Model
{
    protected $fillable = ['hmo_plan_id', 'service_type', 'service_id', 'price'];

    public function plan() { return $this->belongsTo(HmoPlan::class, 'hmo_plan_id'); }
}
