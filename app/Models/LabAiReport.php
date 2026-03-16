<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabAiReport extends Model
{
    protected $fillable = [
        'lab_request_id',
        'technical_comment',
        'clinical_interpretation',
        'patient_explanation',
        'critical_alert',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'critical_alert' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function labRequest()
    {
        return $this->belongsTo(LabRequest::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
