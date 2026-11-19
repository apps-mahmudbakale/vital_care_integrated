<?php

namespace App\Models;

use App\Traits\BranchAware;
use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AntenatalEnrollment extends Model
{
    use HasFactory, BranchAware, RecordsAntenatalAudit;

    /** Cynox gravida labels, keyed by the integer count stored in `gravida`. */
    public const GRAVIDA_LABELS = [
        1 => 'Primi gravida (G1)',
        2 => 'Second gravida (G2)',
        3 => 'Third gravida (G3)',
        4 => 'Fourth gravida (G4)',
        5 => 'Fifth gravida (G5)',
        6 => 'Sixth gravida (G6)',
        7 => 'Seventh gravida (G7)',
        8 => 'Eighth gravida (G8)',
        9 => 'Ninth gravida (G9)',
        10 => 'Tenth gravida (G10)',
        11 => 'Eleventh gravida (G11)',
        12 => 'Twelvth gravida (G12)',
    ];

    /** Cynox parity labels, keyed by the integer count stored in `parity`. */
    public const PARITY_LABELS = [
        0 => 'Zero (P0)',
        1 => 'Primi para (P1)',
        2 => 'Second para (P2)',
        3 => 'Third para (P3)',
        4 => 'Fourth para (P4)',
        5 => 'Fifth para (P5)',
        6 => 'Sixth para (P6)',
        7 => 'Seventh para (P7)',
        8 => 'Eighth para (P8)',
        9 => 'Ninth para (P9)',
        10 => 'Tenth para (P10)',
        11 => 'Eleventh para (P11)',
    ];

    /** @return array<int, string> */
    public static function gravidaOptions(): array
    {
        return self::GRAVIDA_LABELS;
    }

    /** @return array<int, string> */
    public static function parityOptions(): array
    {
        return self::PARITY_LABELS;
    }

    /** Cynox pregnancy choices, stored verbatim in `current_pregnancy`. */
    public const CURRENT_PREGNANCY_LABELS = [
        '1' => 'Single',
        '2' => 'Twins',
        '3' => 'Triplets',
        '4' => 'Quadruplets',
        '>4' => 'Other',
    ];

    protected $fillable = [
        'user_id',
        'patient_id',
        'created_by_id',
        'updated_by_id',
        'completed_by_id',
        'enrollment_no',
        'antenatal_package_id',
        'bill_ref',
        'lmp',
        'gravida',
        'parity',
        'current_pregnancy',
        'alive',
        'miscarriage',
        'indication',
        'start_date',
        'is_active',
        'completed_at',
        'branch_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'completed_at' => 'datetime',
        'is_active' => 'boolean',
        'lmp' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $enrollment) {
            if (empty($enrollment->enrollment_no)) {
                $enrollment->enrollment_no = static::generateEnrollmentNo();
            }

            if (empty($enrollment->created_by_id) && auth()->check()) {
                $enrollment->created_by_id = auth()->id();
            }
        });
    }

    /**
     * Build a human-readable reference that is unique across all branches.
     * Branches must not share a number sequence, so the uniqueness check
     * deliberately ignores the BranchScope global scope.
     */
    public static function generateEnrollmentNo(): string
    {
        do {
            $candidate = 'ANC-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (static::withoutGlobalScopes()->where('enrollment_no', $candidate)->exists());

        return $candidate;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }

    public function package()
    {
        return $this->belongsTo(AntenatalPackage::class, 'antenatal_package_id');
    }

    public function visits()
    {
        return $this->hasMany(AntenatalVisit::class, 'antenatal_enrollment_id');
    }

    public function notes()
    {
        return $this->hasMany(AntenatalNote::class);
    }

    public function labRequests()
    {
        return $this->hasMany(LabRequest::class, 'antenatal_enrollment_id');
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'antenatal_enrollment_id');
    }

    public function drugRequests()
    {
        return $this->hasMany(DrugRequest::class, 'antenatal_enrollment_id');
    }

    public function getEddAttribute()
    {
        return $this->lmp?->copy()->addDays(280);
    }

    public function getGestationalAgeDaysAttribute(): ?int
    {
        if (!$this->lmp) {
            return null;
        }

        if ($this->lmp->isFuture()) {
            return 0;
        }

        return $this->lmp->copy()->startOfDay()->diffInDays(now()->startOfDay());
    }

    public function getGestationalAgeWeeksAttribute(): ?int
    {
        $days = $this->gestational_age_days;

        return $days === null ? null : intdiv($days, 7);
    }

    /** Display form, e.g. "24 wks". Definition: completed weeks since LMP. */
    public function getGestationalAgeAttribute(): string
    {
        $weeks = $this->gestational_age_weeks;

        return $weeks === null ? 'N/A' : $weeks . ' wks';
    }

    public function getGravidaLabelAttribute(): ?string
    {
        if ($this->gravida === null) {
            return null;
        }

        return self::GRAVIDA_LABELS[(int) $this->gravida] ?? 'G' . $this->gravida;
    }

    public function getParityLabelAttribute(): ?string
    {
        if ($this->parity === null) {
            return null;
        }

        return self::PARITY_LABELS[(int) $this->parity] ?? 'P' . $this->parity;
    }

    public function getCurrentPregnancyLabelAttribute(): ?string
    {
        if ($this->current_pregnancy === null || $this->current_pregnancy === '') {
            return null;
        }

        return self::CURRENT_PREGNANCY_LABELS[$this->current_pregnancy] ?? $this->current_pregnancy;
    }

    /** Close the episode and record who closed it. */
    public function complete(User|int|null $completedBy = null): self
    {
        $this->completed_at = $this->completed_at ?? now();
        $this->completed_by_id = is_int($completedBy)
            ? $completedBy
            : ($completedBy?->id ?? auth()->id());
        $this->is_active = false;
        $this->save();

        return $this;
    }

    /** Reopen a closed episode. Only one episode per patient stays active. */
    public function reopen(): self
    {
        static::where('patient_id', $this->patient_id)
            ->whereKeyNot($this->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $this->update([
            'is_active' => true,
            'completed_at' => null,
            'completed_by_id' => null,
        ]);

        return $this;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
