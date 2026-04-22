<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'staff_profile_id', 'type', 'start_date', 'end_date',
        'days', 'reason', 'status', 'reviewed_by', 'review_note', 'reviewed_at',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'reviewed_by');
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'approved'  => 'success',
            'rejected'  => 'danger',
            'cancelled' => 'secondary',
            default     => 'warning',
        };
    }

    public function getDaysCountAttribute(): int
    {
        return $this->start_date->diffInWeekdays($this->end_date) + 1;
    }
}
