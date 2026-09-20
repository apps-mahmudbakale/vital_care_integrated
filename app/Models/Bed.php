<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bed extends Model
{
    protected $fillable = ['ward_id', 'name', 'price', 'status'];

    public function ward()       { return $this->belongsTo(Ward::class); }
    public function admissions() { return $this->hasMany(Admission::class); }
}
