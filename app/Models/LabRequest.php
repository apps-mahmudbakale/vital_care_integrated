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
    ];

    protected $casts = [
        'specimen_received_at' => 'datetime',
    ];

    public function isSpecimenReceived()
    {
        return $this->specimen_received_at !== null;
    }

    public function isPaid()
    {
        $billing = Billing::where('service_id', $this->test_id)
            ->where('bill_ref', $this->request_ref)
            ->where('service', 'LIKE', 'laboratory:%')
            ->first();

        return $billing && $billing->status == 1;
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
}
