<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologistProfile extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'rate_per_report',
        'license_number',
        'specialization',
        'is_active',
    ];

    protected $casts = [
        'rate_per_report' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wallet()
    {
        return $this->hasOne(RadiologistWallet::class);
    }

    public function earnings()
    {
        return $this->hasMany(RadiologistEarning::class);
    }

    public function results()
    {
        return $this->hasMany(RadiologyResult::class);
    }

    public function risReports()
    {
        return $this->hasMany(RisReport::class);
    }

    public function categoryRates()
    {
        return $this->hasMany(RadiologistCategoryRate::class);
    }

    public function getRateForCategory($categoryId)
    {
        $rate = $this->categoryRates()
            ->where('radiology_category_id', $categoryId)
            ->first();
        
        return $rate ? $rate->rate_per_report : $this->rate_per_report;
    }

    public function getTotalEarningsAttribute()
    {
        if ($this->relationLoaded('earnings')) {
            return $this->earnings->where('status', 'paid')->sum('amount');
        }
        return $this->earnings()->where('status', 'paid')->sum('amount');
    }

    public function getPendingEarningsAttribute()
    {
        if ($this->relationLoaded('earnings')) {
            return $this->earnings->where('status', 'pending')->sum('amount');
        }
        return $this->earnings()->where('status', 'pending')->sum('amount');
    }

    public function getTotalReportsAttribute()
    {
        $radiology = $this->relationLoaded('results') ? $this->results->count() : $this->results()->count();
        $ris = $this->relationLoaded('risReports') ? $this->risReports->count() : $this->risReports()->count();
        return $radiology + $ris;
    }
}
