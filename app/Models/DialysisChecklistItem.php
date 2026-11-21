<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisChecklistItem extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'description',
        'is_done',
        'done_by_id',
        'done_at',
    ];

    protected $casts = [
        'is_done' => 'boolean',
        'done_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
