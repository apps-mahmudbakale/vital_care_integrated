<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AntenatalPackage extends Model
{
    protected $fillable = ['name', 'price', 'description', 'status'];

    public function items()       { return $this->hasMany(AntenatalPackageItem::class); }
    public function enrollments() { return $this->hasMany(AntenatalEnrollment::class); }
}
