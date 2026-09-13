<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admission extends Model
{
    use HasFactory, BranchAware;

    protected $fillable = [
        'patient_id',
        'ward_id',
        'bed_id',
        'status',
        'reason',
        'admitted_at',
        'discharged_at',
        'branch_id',
    ];

    protected $casts = [
        'admitted_at' => 'datetime',
        'discharged_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function ward()
    {
        return $this->belongsTo(Ward::class);
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function nursingTasks()
    {
        return $this->hasMany(NursingTask::class);
    }

    public function nursingNotes()
    {
        return $this->hasMany(NursingNote::class);
    }

    public function progressReports()
    {
        return $this->hasMany(ProgressReport::class);
    }
}
