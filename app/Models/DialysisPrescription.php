<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DialysisPrescription extends Model
{
    use BranchAware;

    protected $fillable = [
        'dialysis_session_id',
        'branch_id',
        'user_id',
        'dialyzer_make',
        'dialyzer_model',
        'base_sodium_level',
        'base_bicarb_level',
        'bfr',
        'dfr',
        'dialysate_bath',
        'weight',
        'duration',
        'primary_access',
        'needle_gauge',
        'heparin_bolus',
        'heparin_maint',
        'heparin_stop_time',
        'auto_flow',
        'uf_profiling',
        'sodium_variation_system',
        'justification',
    ];

    protected $casts = [
        'base_sodium_level' => 'decimal:2',
        'base_bicarb_level' => 'decimal:2',
        'weight' => 'decimal:2',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAccessLabelAttribute(): string
    {
        return match ($this->primary_access) {
            'cvc' => 'Central venous catheter',
            'avf' => 'Arteriovenous fistula',
            'avg' => 'Arteriovenous graft',
            'pdc' => 'Peritoneal dialysis catheter',
            default => '—',
        };
    }
}
