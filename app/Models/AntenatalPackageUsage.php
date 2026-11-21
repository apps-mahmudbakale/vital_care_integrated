<?php

namespace App\Models;

use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalPackageUsage extends Model
{
    use HasFactory, RecordsAntenatalAudit;

    protected $fillable = [
        'antenatal_enrollment_id',
        'antenatal_package_item_id',
        'patient_id',
        'antenatal_visit_id',
        'billing_id',
        'service_type',
        'service_id',
        'quantity',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function enrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function packageItem()
    {
        return $this->belongsTo(AntenatalPackageItem::class, 'antenatal_package_item_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function visit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }
}
