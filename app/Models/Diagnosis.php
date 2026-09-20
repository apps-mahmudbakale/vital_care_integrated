<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diagnosis extends Model
{
    protected $fillable = [
        'patient_id', 'check_in_id', 'icd_10_id', 'notes',
        'presenting_complain', 'treatment_plan', 'status', 'user_id',
    ];

    public function patient() { return $this->belongsTo(Patient::class); }
    public function checkIn() { return $this->belongsTo(CheckIn::class); }
    public function icd10()   { return $this->belongsTo(ICD10::class, 'icd_10_id'); }
    public function user()    { return $this->belongsTo(User::class); }
}
