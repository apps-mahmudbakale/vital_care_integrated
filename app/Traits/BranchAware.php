<?php

namespace App\Traits;

use App\Models\Branch;
use App\Models\Scopes\BranchScope;

trait BranchAware
{
    public static function bootBranchAware(): void
    {
        static::addGlobalScope(new BranchScope());

        static::creating(function ($model) {
            if (empty($model->branch_id)) {
                $model->branch_id = session('active_branch_id');
            }
        });

        static::updating(function ($model) {
            // Prevent branch_id from being changed after creation
            if ($model->isDirty('branch_id') && $model->getOriginal('branch_id') !== null) {
                $model->branch_id = $model->getOriginal('branch_id');
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
