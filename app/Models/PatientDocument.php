<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PatientDocument extends Model
{
    protected $fillable = [
        'patient_id',
        'title',
        'document_type',
        'file_path', // Stores relative path in storage/app/public/patient_docs
        'notes',
        'user_id',
        'documentable_type',
        'documentable_id',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
