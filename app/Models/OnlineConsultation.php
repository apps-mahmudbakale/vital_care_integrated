<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineConsultation extends Model
{
    protected $fillable = [
        'patient_id', 'doctor_id', 'consultation_type', 'scheduled_at',
        'meeting_id', 'meeting_token', 'recording_status', 'recording_url',
        'ended_at', 'specialty_id', 'subject', 'description', 'status',
        'preferred_date', 'preferred_time', 'doctor_notes', 'assigned_to',
    ];

    protected $casts = [
        'scheduled_at'   => 'datetime',
        'ended_at'       => 'datetime',
        'preferred_date' => 'date',
    ];

    public function patient()   { return $this->belongsTo(Patient::class); }
    public function doctor()    { return $this->belongsTo(User::class, 'doctor_id'); }
    public function specialty() { return $this->belongsTo(Specialty::class); }
}
