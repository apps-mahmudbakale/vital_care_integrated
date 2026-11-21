<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VitalReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'vital_reference_id',
        'value',
        'check_in_id',
        'user_id',
        'antenatal_enrollment_id',
        'antenatal_visit_id',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        return $this->belongsTo(VitalReference::class, 'vital_reference_id');
    }

    public function antenatalEnrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function antenatalVisit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }
}
