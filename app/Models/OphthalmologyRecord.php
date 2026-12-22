<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OphthalmologyRecord extends Model
{
    use BranchAware, SoftDeletes;

    protected $table = 'ophthalmology_records';

    protected $fillable = [
        'patient_id',
        'branch_id',
        'user_id',
        'check_in_id',
        'visit_date',
        'chief_complaint',
        'va_od',
        'va_os',
        'va_ou',
        'va_pinhole_od',
        'va_pinhole_os',
        'va_glasses_od',
        'va_glasses_os',
        'va_disabilities',
        'va_comment',
        'refraction_od',
        'refraction_os',
        'refraction_data',
        'iop_od',
        'iop_os',
        'slit_lamp_findings',
        'fundus_examination',
        'diagnosis',
        'treatment_plan',
        'medications',
        'follow_up_date',
        'follow_up_notes',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'follow_up_date' => 'date',
        'iop_od' => 'decimal:2',
        'iop_os' => 'decimal:2',
        'refraction_data' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function proceduresPerformed()
    {
        return $this->hasMany(OphthalmologyProcedurePerformed::class, 'ophthalmology_record_id');
    }

    public function prescriptions()
    {
        return $this->hasMany(OphthalmologyPrescription::class, 'ophthalmology_record_id');
    }
}
