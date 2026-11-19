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
        'antenatal_enrollment_id',
        'antenatal_visit_id',
    ];

    public function isPaid(): bool
    {
        return app(\App\Services\Billing\BillingService::class)
            ->isSettled($this->request_ref, 'radiology');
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

    public function antenatalEnrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function antenatalVisit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }
}
