<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DentalRecord extends Model
{
    use BranchAware, SoftDeletes;

    protected $table = 'dental_records';

    protected $fillable = [
        'patient_id',
        'branch_id',
        'user_id',
        'visit_date',
        'chief_complaint',
        'intraoral_examination',
        'extraoral_examination',
        'periodontal_status',
        'occlusion',
        'tooth_findings',
        'diagnosis',
        'treatment_plan',
        'radiographs',
        'medications',
        'follow_up_date',
        'follow_up_notes',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'follow_up_date' => 'date',
        'tooth_findings' => 'array',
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

    public function proceduresPerformed()
    {
        return $this->hasMany(DentalProcedurePerformed::class, 'dental_record_id');
    }

    public function prescriptions()
    {
        return $this->hasMany(DentalPrescription::class, 'dental_record_id');
    }

    public function clinicalNotes()
    {
        return $this->morphMany(ClinicalNote::class, 'noteable')->latest();
    }

    public function documents()
    {
        return $this->morphMany(PatientDocument::class, 'documentable')->latest();
    }
}
