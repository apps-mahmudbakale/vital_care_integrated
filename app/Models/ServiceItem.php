<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceItem extends Model
{
    protected $fillable = ['description', 'category', 'serviceable_type', 'serviceable_id'];

    public function serviceable() { return $this->morphTo(); }
    public function costs()       { return $this->hasMany(ServiceItemCost::class); }
}
