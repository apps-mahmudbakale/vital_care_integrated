<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressReport extends Model
{
    protected $fillable = [
        'admission_id',
        'user_id',
        'note',
        'treatment_plan',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the admission that owns this progress report
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * Get the user who created this progress report
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the user can delete this progress report
     */
    public function canDelete(User $user): bool
    {
        return $user->id === $this->user_id || $user->hasRole('Admin');
    }

    /**
     * Get formatted creation date
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->created_at->format('d M Y, H:i');
    }

    /**
     * Get creator's full name
     */
    public function getCreatorNameAttribute(): string
    {
        return $this->user?->FullName() ?? 'Unknown User';
    }

    /**
     * Scope to get reports for an admission ordered by latest first
     */
    public function scopeForAdmission($query, $admissionId)
    {
        return $query->where('admission_id', $admissionId)->latest();
    }

    /**
     * Scope to get reports created by a specific user
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
