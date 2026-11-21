<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fills created_by_id / updated_by_id from model events.
 *
 * The project does not use spatie/laravel-activitylog; actor columns are
 * maintained on the records themselves. Existing author columns (user_id)
 * are left untouched.
 */
trait RecordsDialysisAudit
{
    protected static function bootRecordsDialysisAudit(): void
    {
        static::creating(function (Model $model) {
            if (!auth()->check()) {
                return;
            }

            if (empty($model->created_by_id)) {
                $model->created_by_id = auth()->id();
            }

            if (empty($model->updated_by_id)) {
                $model->updated_by_id = auth()->id();
            }
        });

        static::updating(function (Model $model) {
            if (auth()->check()) {
                $model->updated_by_id = auth()->id();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
