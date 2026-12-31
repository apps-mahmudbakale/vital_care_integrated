<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineConsultation extends Model
{
    protected $fillable = [
        'patient_id', 'doctor_id', 'specialty_id',
        'consultation_type', 'scheduled_at',
        'subject', 'description', 'status',
        'preferred_date', 'preferred_time',
        'doctor_notes', 'assigned_to',
        'meeting_id', 'meeting_token',
        'recording_status', 'recording_url',
        'ended_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'ended_at'     => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function assignedDoctor()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending'     => 'bg-label-warning',
            'accepted'    => 'bg-label-info',
            'in_progress' => 'bg-label-primary',
            'completed'   => 'bg-label-success',
            'cancelled'   => 'bg-label-danger',
            default       => 'bg-label-secondary',
        };
    }

    public function isLive(): bool
    {
        return $this->status === 'in_progress' && $this->meeting_id;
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
