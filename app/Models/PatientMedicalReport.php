<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

class PatientMedicalReport extends Model
{
    use BranchAware;
    use HasFactory;
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_UNAPPROVED = 'unapproved';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_CANCELLED = 'cancelled';

    public const NOTE_FINDINGS = 'findings';
    public const NOTE_GENERAL = 'note';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_UNAPPROVED => 'Awaiting Approval',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    /** The only status changes the workflow allows. */
    public const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_UNAPPROVED, self::STATUS_CANCELLED],
        self::STATUS_UNAPPROVED => [self::STATUS_APPROVED, self::STATUS_CANCELLED],
        self::STATUS_APPROVED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = [
        'patient_id',
        'report_id',
        'note',
        'status',
        'created_by_id',
        'add_note_by_id',
        'add_note_at',
        'approved_by_id',
        'approved_at',
        'cancelled_by_id',
        'cancelled_at',
        'bill_ref',
        'queue_entry_id',
        'branch_id',
    ];

    protected $casts = [
        'add_note_at'  => 'datetime',
        'approved_at'  => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(MedicalReportCatalog::class, 'report_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function noteAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'add_note_by_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(MedicalReportNote::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    public function queueEntry(): BelongsTo
    {
        return $this->belongsTo(QueueEntry::class);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function assertTransitionTo(string $status): void
    {
        if (!$this->canTransitionTo($status)) {
            throw new InvalidArgumentException(
                "Cannot change a {$this->status} medical report to {$status}."
            );
        }
    }
}
