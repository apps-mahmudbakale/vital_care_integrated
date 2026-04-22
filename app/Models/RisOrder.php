<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RisOrder extends Model
{
    use BranchAware, HasFactory, SoftDeletes;

    protected $fillable = [
        'order_ref',
        'branch_id',
        'radiology_category_id',
        'radiology_test_id',
        'radiologist_profile_id',
        'patient_id',
        'external_patient_id',
        'created_by',
        'subject_name',
        'subject_dob',
        'subject_sex',
        'subject_phone',
        'priority',
        'status',
        'referring_clinician',
        'referring_facility',
        'clinical_indication',
        'study_instance_uid',
    ];

    protected $casts = [
        'subject_dob' => 'date',
    ];

    // Relationships
    public function category()
    {
        return $this->belongsTo(RadiologyCategory::class, 'radiology_category_id');
    }

    public function test()
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
    }

    public function radiologistProfile()
    {
        return $this->belongsTo(RadiologistProfile::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function report()
    {
        return $this->hasOne(RisReport::class, 'ris_order_id');
    }

    // Boot hook for auto-generating order_ref
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->order_ref)) {
                $maxRetries = 10;
                $attempt = 0;

                do {
                    $model->order_ref = static::generateOrderRef();
                    $attempt++;
                } while (static::where('order_ref', $model->order_ref)->exists() && $attempt < $maxRetries);

                if ($attempt >= $maxRetries) {
                    throw new \Exception('Failed to generate unique order_ref after ' . $maxRetries . ' attempts');
                }
            }
        });
    }

    // Helper methods
    public static function generateOrderRef(): string
    {
        return 'RIS-' . strtoupper(str()->random(8));
    }

    public function hasStudyUid(): bool
    {
        return !empty($this->study_instance_uid);
    }

    public function isAssigned(): bool
    {
        return $this->status === 'Assigned' && !empty($this->radiologist_profile_id);
    }

    public function isReported(): bool
    {
        return $this->status === 'Reported';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }
}
