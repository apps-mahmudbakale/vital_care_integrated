<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'number',
        'patient_id',
        'plan_id',
        'invoice_date',
        'period_start',
        'period_end',
        'status',
        'total',
        'notes',
        'issued_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'period_start' => 'date',
        'period_end'   => 'date',
        'total'        => 'decimal:2',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(HmoPlan::class, 'plan_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SponsorPayment::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public static function nextNumber(): string
    {
        $last = static::max('id') ?? 0;

        return 'INV-' . str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }

    public function recalculate(): void
    {
        $this->update(['total' => $this->lines()->sum('amount')]);
    }
}
