<?php

namespace App\Models;

use App\Traits\BranchAware;
use App\Traits\RecordsDialysisAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

class DialysisSession extends Model
{
    use BranchAware;
    use HasFactory;
    use RecordsDialysisAudit;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const SCHEDULE_MORNING = 'morning';
    public const SCHEDULE_AFTERNOON = 'afternoon';
    public const SCHEDULE_EVENING = 'evening';
    public const SCHEDULE_NIGHT = 'night';

    public const OUTCOME_SUCCESS = 'success';
    public const OUTCOME_NEGATIVE = 'negative';

    public const STATUSES = [
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_IN_PROGRESS => 'In Progress',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const SCHEDULES = [
        self::SCHEDULE_MORNING => 'Morning',
        self::SCHEDULE_AFTERNOON => 'Afternoon',
        self::SCHEDULE_EVENING => 'Evening',
        self::SCHEDULE_NIGHT => 'Night',
    ];

    public const OUTCOMES = [
        self::OUTCOME_SUCCESS => 'Successful Treatment',
        self::OUTCOME_NEGATIVE => 'Unsuccessful Treatment',
    ];

    /** Allowed state transitions. Completed and cancelled are terminal. */
    public const TRANSITIONS = [
        self::STATUS_SCHEDULED => [self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED],
        self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = [
        'patient_id',
        'dialysis_id',
        'user_id',
        'session_no',
        'schedule',
        'station_id',
        'scheduled_start',
        'scheduled_end',
        'machine_id',
        'diabetic',
        'nephrologist_id',
        'scheduled_at',
        'started_at',
        'ended_at',
        'status',
        'outcome',
        'concluded_at',
        'concluded_by_id',
        'cancelled_at',
        'cancelled_by_id',
        'notes',
        'presenting_complaint',
        'treatment_plan',
        'amount_billed',
        'bill_ref',
        'branch_id',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'scheduled_start' => 'datetime',
        'scheduled_end' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'concluded_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'diabetic' => 'boolean',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dialysis(): BelongsTo
    {
        return $this->belongsTo(Dialysis::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nephrologist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nephrologist_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(DialysisStation::class, 'station_id');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(DialysisMachine::class, 'machine_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Billing::class, 'dialysis_session_id');
    }

    public function dialysisNotes(): HasMany
    {
        return $this->hasMany(DialysisNote::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(DialysisPrescription::class, 'dialysis_session_id');
    }

    public function machineInfo(): HasOne
    {
        return $this->hasOne(DialysisMachineInfo::class, 'dialysis_session_id');
    }

    public function treatmentInfos(): HasMany
    {
        return $this->hasMany(DialysisTreatmentInfo::class, 'dialysis_session_id');
    }

    public function labResults(): HasMany
    {
        return $this->hasMany(DialysisLabResult::class, 'dialysis_session_id');
    }

    public function medications(): HasMany
    {
        return $this->hasMany(DialysisMedication::class, 'dialysis_session_id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(DialysisMeasurement::class, 'dialysis_session_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(DialysisChecklistItem::class, 'dialysis_session_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DialysisTask::class, 'dialysis_session_id');
    }

    public function fluidEntries(): HasMany
    {
        return $this->hasMany(DialysisFluidEntry::class, 'dialysis_session_id');
    }

    public function consumableUses(): HasMany
    {
        return $this->hasMany(DialysisConsumableUse::class, 'dialysis_session_id');
    }

    public function consumableRequests(): HasMany
    {
        return $this->hasMany(ConsumableRequest::class, 'dialysis_session_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(DialysisConsent::class, 'dialysis_session_id');
    }

    public function disinfectionLogs(): HasMany
    {
        return $this->hasMany(DialysisDisinfectionLog::class, 'dialysis_session_id');
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function assertTransitionTo(string $status): void
    {
        if (!$this->canTransitionTo($status)) {
            throw new InvalidArgumentException(
                "Cannot change a {$this->status} dialysis session to {$status}."
            );
        }
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'bg-label-info',
            self::STATUS_IN_PROGRESS => 'bg-label-warning',
            self::STATUS_COMPLETED => 'bg-label-success',
            self::STATUS_CANCELLED => 'bg-label-danger',
            default => 'bg-label-secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function getScheduleLabelAttribute(): string
    {
        return self::SCHEDULES[$this->schedule] ?? ucfirst((string) $this->schedule);
    }

    public function getOutcomeLabelAttribute(): ?string
    {
        return $this->outcome ? (self::OUTCOMES[$this->outcome] ?? $this->outcome) : null;
    }
}
