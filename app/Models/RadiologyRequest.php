<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;

class RadiologyRequest extends Model
{
    use BranchAware;

    protected $fillable = [
        'patient_id',
        'check_in_id',
        'radiology_test_id',
        'user_id',
        'request_note',
        'request_ref',
        'priority',
        'status',
        'findings',
        'study_instance_uid',
        'branch_id',
        'queue_entry_id',
    ];

    public function isPaid()
    {
        $billing = Billing::where('service_id', $this->radiology_test_id)
            ->where('bill_ref', $this->request_ref)
            ->where('service', 'LIKE', 'radiology:%')
            ->first();

        return $billing && $billing->status == 1;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function test()
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function result()
    {
        return $this->hasOne(RadiologyResult::class, 'radiology_request_id');
    }
    public function queueEntry()
    {
        return $this->belongsTo(QueueEntry::class);
    }
}
