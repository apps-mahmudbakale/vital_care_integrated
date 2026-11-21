<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisConsumableUse extends Model
{
    use BranchAware;

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_DISPENSED = 'dispensed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'consumable_request_id',
        'item',
        'quantity',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function consumableRequest(): BelongsTo
    {
        return $this->belongsTo(ConsumableRequest::class, 'consumable_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
