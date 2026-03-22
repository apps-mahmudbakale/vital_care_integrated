<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class RisReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ris_order_id',
        'radiologist_profile_id',
        'patient_id',
        'submitted_by',
        'approved_by',
        'findings',
        'is_approved',
        'approved_at',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    // Relationships
    public function order(): BelongsTo
    {
        return $this->belongsTo(RisOrder::class, 'ris_order_id');
    }

    public function radiologistProfile(): BelongsTo
    {
        return $this->belongsTo(RadiologistProfile::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function earning(): HasOne
    {
        return $this->hasOne(RadiologistEarning::class, 'ris_report_id');
    }
}
