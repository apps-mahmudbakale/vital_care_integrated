<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisTreatmentInfo extends Model
{
    use BranchAware;

    public const TYPE_PRE = 'pre';
    public const TYPE_POST = 'post';

    public const TYPES = [
        self::TYPE_PRE => 'Pre-Treatment',
        self::TYPE_POST => 'Post-Treatment',
    ];

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'type',
        'weight',
        'systolic',
        'diastolic',
        'pulse',
        'temperature',
        'respiration',
        'complaints',
        'access_check_performed',
        'patent',
        'blood_drawn',
        'last_post_weight',
        'goal',
        'bolus',
        'clotting_time',
        'actual_ktv',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'systolic' => 'decimal:2',
        'diastolic' => 'decimal:2',
        'pulse' => 'decimal:2',
        'temperature' => 'decimal:2',
        'respiration' => 'decimal:2',
        'last_post_weight' => 'decimal:2',
        'access_check_performed' => 'boolean',
        'patent' => 'boolean',
        'blood_drawn' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function getBloodPressureAttribute(): string
    {
        return ($this->systolic ?? '—') . '/' . ($this->diastolic ?? '—');
    }
}
