<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ward extends Model
{
    protected $fillable = ['name', 'location', 'description'];

    public function beds()       { return $this->hasMany(Bed::class); }
    public function admissions() { return $this->hasMany(Admission::class); }
}
