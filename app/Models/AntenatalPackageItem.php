<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalPackageItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'antenatal_package_id',
        'itemable_id',
        'itemable_type',
        'limit',
    ];

    public function package()
    {
        return $this->belongsTo(AntenatalPackage::class, 'antenatal_package_id');
    }

    public function itemable()
    {
        return $this->morphTo();
    }
}
