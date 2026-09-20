<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureOrder extends Model
{
    protected $fillable = [
        'branch_id', 'check_in_id', 'patient_id', 'procedure_id',
        'icd_10_id', 'notes', 'status', 'start_time', 'end_time', 'user_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time'   => 'datetime',
    ];

    public function patient()        { return $this->belongsTo(Patient::class); }
    public function procedure()      { return $this->belongsTo(Procedure::class); }
    public function checkIn()        { return $this->belongsTo(CheckIn::class); }
    public function user()           { return $this->belongsTo(User::class); }
    public function branch()         { return $this->belongsTo(Branch::class); }
    public function notes()          { return $this->hasMany(ProcedureNote::class); }
    public function checklistItems() { return $this->hasMany(ProcedureChecklistItem::class); }
    public function consents()       { return $this->hasMany(ProcedureConsent::class); }
    public function nursingTasks()   { return $this->hasMany(NursingTask::class); }
}
