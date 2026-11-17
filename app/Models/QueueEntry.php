<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BranchAware;

class QueueEntry extends Model
{
    use HasFactory, BranchAware;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'check_in_id',
        'department_id',
        'service_type',
        'queue_number',
        'status',
        'priority',
        'check_in_time',
        'queue_entry_time',
        'service_start_time',
        'completion_time',
        'hold_reason',
        'held_at',
        'assigned_staff_id',
        'notes',
        'reference',
        'branch_id',
    ];

    protected $casts = [
        'service_type' => 'string',
        'status' => 'string',
        'priority' => 'string',
        'check_in_time' => 'datetime',
        'queue_entry_time' => 'datetime',
        'service_start_time' => 'datetime',
        'completion_time' => 'datetime',
        'held_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function scopeWaiting($query)
    {
        return $query->where('status', 'waiting');
    }

    public function scopeInService($query)
    {
        return $query->where('status', 'in_service');
    }

    public function scopeOnHold($query)
    {
        return $query->where('status', 'on_hold');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeByService($query, $serviceType)
    {
        return $query->where('service_type', $serviceType);
    }

    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    public function isWaiting(): bool
    {
        return $this->status === 'waiting';
    }

    public function isInService(): bool
    {
        return $this->status === 'in_service';
    }

    public function isOnHold(): bool
    {
        return $this->status === 'on_hold';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'waiting' => 'primary',
            'in_service' => 'success',
            'on_hold' => 'warning',
            'completed' => 'secondary',
            'cancelled' => 'danger',
            default => 'secondary',
        };
    }

    public function getPriorityColor(): string
    {
        return match($this->priority) {
            'emergency' => 'danger',
            'high' => 'warning',
            'normal' => 'secondary',
            'low' => 'light',
            default => 'secondary',
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match($this->status) {
            'waiting' => 'bg-label-primary text-label-primary',
            'in_service' => 'bg-label-success text-label-success',
            'on_hold' => 'bg-label-warning text-label-warning',
            'completed' => 'bg-label-secondary text-label-secondary',
            'cancelled' => 'bg-label-danger text-label-danger',
            default => 'bg-label-secondary text-label-secondary',
        };
    }
}