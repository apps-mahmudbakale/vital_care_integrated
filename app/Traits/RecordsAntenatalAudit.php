<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lightweight created_by / updated_by audit for antenatal records.
 *
 * The project does not use spatie/laravel-activitylog, so actor columns are
 * filled from model events instead. Existing author columns (Enrollment
 * created_by_id, Visit/Note user_id) are left intact.
 */
trait RecordsAntenatalAudit
{
    protected static function bootRecordsAntenatalAudit(): void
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
