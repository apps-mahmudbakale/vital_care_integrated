<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisFluidEntry extends Model
{
    use BranchAware;

    public const ROUTES = [
        'iv' => 'Intravenous',
        'oral' => 'Oral',
        'ng' => 'Nasogastric',
        'other' => 'Other',
    ];

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'route',
        'volume',
        'administered_at',
        'notes',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
        'administered_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
