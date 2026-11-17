<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;

class ProcedureOrder extends Model
{
    use BranchAware;

    protected $fillable = [
        'check_in_id',
        'patient_id',
        'procedure_id',
        'icd_10_id',
        'notes',
        'status',
        'start_time',
        'end_time',
        'user_id',
        'branch_id',
        'queue_entry_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function procedure()
    {
        return $this->belongsTo(Procedure::class);
    }

    public function icd10()
    {
        return $this->belongsTo(ICD10::class, 'icd_10_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function procedureNotes()
    {
        return $this->hasMany(ProcedureNote::class);
    }

    public function checklistItems()
    {
        return $this->hasMany(ProcedureChecklistItem::class);
    }

    public function consents()
    {
        return $this->hasMany(ProcedureConsent::class);
    }

    public function nursingTasks()
    {
        return $this->hasMany(NursingTask::class);
    }

    public function consumableRequests()
    {
        return $this->hasMany(ConsumableRequest::class);
    }
    public function queueEntry()
    {
        return $this->belongsTo(QueueEntry::class);
    }
}
