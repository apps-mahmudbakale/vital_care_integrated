<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;

class LabRequest extends Model
{
    use BranchAware;

    protected $fillable = [
        'patient_id',
        'check_in_id',
        'test_id',
        'user_id',
        'request_note',
        'request_ref',
        'priority',
        'status',
        'findings',
        'specimen_received_at',
        'branch_id',
        'queue_entry_id',
        'antenatal_enrollment_id',
        'antenatal_visit_id',
    ];

    protected $casts = [
        'specimen_received_at' => 'datetime',
    ];

    public function isSpecimenReceived()
    {
        return $this->specimen_received_at !== null;
    }

    public function isPaid(): bool
    {
        return app(\App\Services\Billing\BillingService::class)
            ->isSettled($this->request_ref, 'laboratory');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function test()
    {
        return $this->belongsTo(LabTest::class, 'test_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function result()
    {
        return $this->hasOne(LabResult::class);
    }

    public function aiReport()
    {
        return $this->hasOne(LabAiReport::class);
    }
    public function queueEntry()
    {
        return $this->belongsTo(QueueEntry::class);
    }

    public function antenatalEnrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function antenatalVisit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }
}
