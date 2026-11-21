<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admission extends Model
{
    use BranchAware;

    public const STATUS_ADMITTED = 'admitted';
    public const STATUS_DISCHARGED = 'discharged';

    /** Discharge outcomes offered on the discharge form. */
    public const OUTCOMES = [
        'recovered' => 'Recovered',
        'referred'  => 'Referred',
        'absconded' => 'Absconded',
        'died'      => 'Died',
        'lama'      => 'Left Against Medical Advice',
    ];

    protected $fillable = [
        'admission_no',
        'patient_id',
        'ward_id',
        'bed_id',
        'consultant_id',
        'status',
        'reason',
        'outcome',
        'cause_of_death',
        'is_critical',
        'admitted_at',
        'bed_charged_through',
        'expected_discharge_at',
        'discharged_at',
        'discharged_by',
        'settlement_waiver_reason',
        'branch_id',
    ];

    protected $casts = [
        'admitted_at'          => 'datetime',
        'bed_charged_through'  => 'date',
        'expected_discharge_at' => 'datetime',
        'discharged_at'        => 'datetime',
        'is_critical'          => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (Admission $admission) {
            if (!$admission->admission_no) {
                $admission->forceFill(['admission_no' => static::formatNumber($admission->id)])->saveQuietly();
            }
        });
    }

    public static function formatNumber(int $id): string
    {
        return 'ADM-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consultant_id');
    }

    public function discharger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discharged_by');
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(AdmissionTransfer::class);
    }

    public function nursingTasks(): HasMany
    {
        return $this->hasMany(NursingTask::class);
    }

    public function nursingNotes(): HasMany
    {
        return $this->hasMany(NursingNote::class);
    }

    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class);
    }

    public function fluidEntries(): HasMany
    {
        return $this->hasMany(FluidEntry::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ADMITTED;
    }

    /**
     * Unsettled patient-bearing charges raised during this stay.
     */
    public function outstandingBalance(): float
    {
        return (float) $this->billings()
            ->unsettled()
            ->get()
            ->sum(fn (Billing $billing) => $billing->outstanding());
    }

    public function lengthOfStay(): int
    {
        $end = $this->discharged_at ?? now();

        return (int) $this->admitted_at->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
    }
}
