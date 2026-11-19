<?php

namespace App\Models;

use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalPackageItem extends Model
{
    use HasFactory, RecordsAntenatalAudit;

    protected $fillable = [
        'antenatal_package_id',
        'itemable_id',
        'itemable_type',
        'limit',
        'created_by_id',
        'updated_by_id',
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
