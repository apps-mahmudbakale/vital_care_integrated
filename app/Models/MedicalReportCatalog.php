<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalReportCatalog extends Model
{
    use BranchAware;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'medical_report_catalog';

    protected $fillable = [
        'name',
        'description',
        'price',
        'active',
        'service_item_id',
        'branch_id',
    ];

    protected $casts = [
        'price'  => 'decimal:2',
        'active' => 'boolean',
    ];

    public function serviceItem(): BelongsTo
    {
        return $this->belongsTo(ServiceItem::class);
    }

    public function patientReports(): HasMany
    {
        return $this->hasMany(PatientMedicalReport::class, 'report_id');
    }

    /**
     * The chargeable price for this catalog entry. The service item tariff is
     * kept in sync with `price` by MedicalReportService; this is a safe read
     * fallback for views and settings.
     */
    public function defaultPrice(): float
    {
        return (float) $this->price;
    }
}
