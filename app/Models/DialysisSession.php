<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisSession extends Model
{
    use BranchAware;

    protected $fillable = [
        'patient_id',
        'dialysis_id',
        'user_id',
        'scheduled_at',
        'started_at',
        'ended_at',
        'status',
        'notes',
        'amount_billed',
        'branch_id',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dialysis(): BelongsTo
    {
        return $this->belongsTo(Dialysis::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dialysisNotes()
    {
        return $this->hasMany(DialysisNote::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'scheduled'   => 'bg-label-info',
            'in_progress' => 'bg-label-warning',
            'completed'   => 'bg-label-success',
            'cancelled'   => 'bg-label-danger',
            default       => 'bg-label-secondary',
        };
    }
}
