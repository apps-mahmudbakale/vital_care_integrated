<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisMalfunctionResolution extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_malfunction_report_id',
        'branch_id',
        'user_id',
        'description',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(DialysisMalfunctionReport::class, 'dialysis_malfunction_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
