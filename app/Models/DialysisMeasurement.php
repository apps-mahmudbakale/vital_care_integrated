<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisMeasurement extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'vital_reference_id',
        'value',
        'comment',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function vital(): BelongsTo
    {
        return $this->belongsTo(VitalReference::class, 'vital_reference_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
