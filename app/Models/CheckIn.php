<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $fillable = [
        'branch_id', 'patient_id', 'check_in_date', 'clinic_id',
        'appointment_type_id', 'specialty_id', 'appointment_id',
        'status', 'charted_at',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'charted_at'    => 'datetime',
    ];

    public function patient()         { return $this->belongsTo(Patient::class); }
    public function clinic()          { return $this->belongsTo(Clinic::class); }
    public function specialty()       { return $this->belongsTo(Specialty::class); }
    public function appointment()     { return $this->belongsTo(Appointment::class); }
    public function appointmentType() { return $this->belongsTo(AppointmentType::class); }
    public function branch()          { return $this->belongsTo(Branch::class); }
    public function diagnoses()       { return $this->hasMany(Diagnosis::class); }
    public function prescriptions()   { return $this->hasMany(Prescription::class); }
    public function drugRequests()    { return $this->hasMany(DrugRequest::class); }
    public function consumableRequests() { return $this->hasMany(ConsumableRequest::class); }
}
