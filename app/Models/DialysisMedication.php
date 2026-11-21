<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisMedication extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'drug_id',
        'generic_id',
        'administered_at',
        'dosage',
    ];

    protected $casts = [
        'administered_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class);
    }

    public function generic(): BelongsTo
    {
        return $this->belongsTo(DrugGeneric::class, 'generic_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getItemNameAttribute(): string
    {
        return $this->drug?->name ?? $this->generic?->name ?? '—';
    }
}
