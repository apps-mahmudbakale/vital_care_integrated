<?php

namespace App\Models;

use App\Traits\BranchAware;
use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AntenatalVisit extends Model
{
    use HasFactory, BranchAware, SoftDeletes, RecordsAntenatalAudit;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'antenatal_enrollment_id',
        'patient_id',
        'branch_id',
        'user_id',
        'created_by_id',
        'updated_by_id',
        'visit_date',
        'visit_no',
        'weight_kg',
        'systolic',
        'diastolic',
        'pulse',
        'temperature',
        'fundal_height_cm',
        'fetal_heart_rate',
        'presentation',
        'lie',
        'engagement',
        'complaint',
        'assessment',
        'plan',
        'follow_up_date',
        'fulfilment_locations',
        'status',
    ];

    protected $casts = [
        'visit_date' => 'datetime',
        'follow_up_date' => 'date',
        'weight_kg' => 'decimal:2',
        'temperature' => 'decimal:2',
        'fundal_height_cm' => 'decimal:2',
        'fulfilment_locations' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $visit) {
            $visit->visit_date ??= now();
            $visit->status ??= self::STATUS_DRAFT;

            if (empty($visit->visit_no) && $visit->antenatal_enrollment_id) {
                $visit->visit_no = static::nextVisitNumber($visit->antenatal_enrollment_id);
            }

            if (empty($visit->user_id) && auth()->check()) {
                $visit->user_id = auth()->id();
            }
        });
    }

    /** Per-enrolment sequence; soft-deleted visits keep their number. */
    public static function nextVisitNumber(int $enrollmentId): int
    {
        return (int) (static::withTrashed()
            ->withoutGlobalScopes()
            ->where('antenatal_enrollment_id', $enrollmentId)
            ->max('visit_no')) + 1;
    }

    public function enrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function notes()
    {
        return $this->hasMany(AntenatalNote::class, 'antenatal_visit_id');
    }

    public function diagnoses()
    {
        return $this->hasMany(Diagnosis::class, 'antenatal_visit_id');
    }

    public function labRequests()
    {
        return $this->hasMany(LabRequest::class, 'antenatal_visit_id');
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'antenatal_visit_id');
    }

    public function drugRequests()
    {
        return $this->hasMany(DrugRequest::class, 'antenatal_visit_id');
    }

    public function vitals()
    {
        return $this->hasMany(VitalReading::class, 'antenatal_visit_id');
    }

    public function scopeDrafts($query)
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function markCompleted(): self
    {
        $this->status = self::STATUS_COMPLETED;
        $this->save();

        return $this;
    }
}
