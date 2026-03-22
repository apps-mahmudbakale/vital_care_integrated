<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory, BranchAware;

    protected $fillable = [
        'patient_id',
        'appointment_type_id',
        'clinic_id',
        'specialty_id',
        'start_at',
        'end_at',
        'is_all_day',
        'is_follow_up',
        'status',
        'notes',
        'created_by',
        'branch_id',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_all_day' => 'boolean',
        'is_follow_up' => 'boolean',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointmentType()
    {
        return $this->belongsTo(AppointmentType::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function specialty()
    {
        return $this->belongsTo(Specialty::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checkIn()
    {
        return $this->hasOne(\App\Models\CheckIn::class, 'appointment_id');
    }

    public function isCharted(): bool
    {
        return $this->checkIn?->status === 'completed';
    }

    public function canEditChart(): bool
    {
        $chartedAt = $this->checkIn?->charted_at;
        if (!$chartedAt) return false;
        return now()->diffInHours($chartedAt, false) <= 3;
    }
}
