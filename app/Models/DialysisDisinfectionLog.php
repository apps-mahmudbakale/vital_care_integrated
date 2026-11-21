<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DialysisDisinfectionLog extends Model
{
    use BranchAware;

    protected $fillable = [
        'branch_id',
        'dialysis_session_id',
        'disinfectant_consumable_id',
        'complete',
        'passed',
        'done_by_id',
        'reviewed_by_id',
        'comment',
        'performed_at',
    ];

    protected $casts = [
        'complete' => 'boolean',
        'passed' => 'boolean',
        'performed_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function disinfectant(): BelongsTo
    {
        return $this->belongsTo(Consumable::class, 'disinfectant_consumable_id');
    }

    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function machines(): BelongsToMany
    {
        return $this->belongsToMany(
            DialysisMachine::class,
            'dialysis_disinfection_log_machine',
            'dialysis_disinfection_log_id',
            'dialysis_machine_id'
        );
    }

    public function types(): BelongsToMany
    {
        return $this->belongsToMany(
            DialysisDisinfectionType::class,
            'dialysis_disinfection_log_type',
            'dialysis_disinfection_log_id',
            'dialysis_disinfection_type_id'
        );
    }
}
