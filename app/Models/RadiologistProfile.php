<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadiologistProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'license_number',
        'specialization',
        'is_active',
        'rate_per_report',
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

    /**
     * Resolve what this radiologist earns for a single report in an imaging category.
     *
     * A category-specific rate always wins; the radiologist's default
     * rate_per_report is the fallback for any modality they have not priced.
     *
     * Returns null when the radiologist has no usable rate for the study, which
     * callers treat as "unrated" and block on — so a missing rate can never
     * silently produce a study-less earning. An explicit zero is treated the
     * same as missing, since it is never a deliberate price point here.
     */
    public function getRateForCategory(?int $categoryId): ?float
    {
        $rate = $categoryId
            ? $this->categoryRates()
                ->where('radiology_category_id', $categoryId)
                ->value('rate_per_report')
            : null;

        $rate ??= $this->rate_per_report;

        return $rate !== null && (float) $rate > 0 ? (float) $rate : null;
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
