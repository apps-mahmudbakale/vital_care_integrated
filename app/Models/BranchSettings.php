<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchSettings extends Model
{
    use HasFactory;
    protected $fillable = [
        'branch_id',
        'show_laboratory',
        'show_pharmacy',
        'show_radiology',
        'show_billing',
        'show_admission',
        'show_appointments',
        'clinic_type',
        'auto_checkin',
        'ris_mode_enabled',
        'show_ophthalmology',
        'show_dental',
        'show_antenatal',
        'show_dialysis',
        'show_medical_reports',
        'billing_mode',
        'antenatal_service_points',
    ];

    protected $casts = [
        'show_laboratory'  => 'boolean',
        'show_pharmacy'    => 'boolean',
        'show_radiology'   => 'boolean',
        'show_billing'     => 'boolean',
        'show_admission'   => 'boolean',
        'show_appointments'=> 'boolean',
        'auto_checkin'     => 'boolean',
        'ris_mode_enabled' => 'boolean',
        'show_ophthalmology' => 'boolean',
        'show_dental'      => 'boolean',
        'show_antenatal'   => 'boolean',
        'show_dialysis'    => 'boolean',
        'show_medical_reports' => 'boolean',
        'antenatal_service_points' => 'array',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
