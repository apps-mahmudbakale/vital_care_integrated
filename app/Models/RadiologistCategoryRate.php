<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiologistCategoryRate extends Model
{
    protected $fillable = [
        'radiologist_profile_id',
        'radiology_category_id',
        'rate_per_report',
    ];

    protected $casts = [
        'rate_per_report' => 'decimal:2',
    ];

    public function radiologistProfile()
    {
        return $this->belongsTo(RadiologistProfile::class);
    }

    public function category()
    {
        return $this->belongsTo(RadiologyCategory::class, 'radiology_category_id');
    }
}
