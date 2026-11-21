<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DialysisDisinfectionType extends Model
{
    use BranchAware;

    protected $fillable = [
        'branch_id',
        'name',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function logs(): BelongsToMany
    {
        return $this->belongsToMany(
            DialysisDisinfectionLog::class,
            'dialysis_disinfection_log_type',
            'dialysis_disinfection_type_id',
            'dialysis_disinfection_log_id'
        );
    }
}
