<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AntenatalPackageItem extends Model
{
    protected $fillable = ['antenatal_package_id', 'itemable_id', 'itemable_type', 'limit'];

    public function package()  { return $this->belongsTo(AntenatalPackage::class); }
    public function itemable() { return $this->morphTo(); }
}
