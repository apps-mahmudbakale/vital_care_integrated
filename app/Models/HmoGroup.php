<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HmoGroup extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address'];

    public function plans() { return $this->hasMany(HmoPlan::class, 'hmo_id'); }
}
