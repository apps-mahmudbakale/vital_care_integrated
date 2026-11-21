<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalReportNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_medical_report_id',
        'user_id',
        'body',
        'type',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(PatientMedicalReport::class, 'patient_medical_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFindings(): bool
    {
        return $this->type === PatientMedicalReport::NOTE_FINDINGS;
    }
}
