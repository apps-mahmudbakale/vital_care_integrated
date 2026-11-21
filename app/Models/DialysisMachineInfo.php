<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisMachineInfo extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'machine_id',
        'machine_conductivity',
        'manual_conductivity',
        'machine_temperature',
        'ph',
        'alarms_test_passed',
        'pressure_holding_test_passed',
        'recirculation_performed',
    ];

    protected $casts = [
        'alarms_test_passed' => 'boolean',
        'pressure_holding_test_passed' => 'boolean',
        'recirculation_performed' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
