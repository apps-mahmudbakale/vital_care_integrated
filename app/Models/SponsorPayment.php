<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SponsorPayment extends Model
{
    use BranchAware;

    protected $fillable = [
        'plan_id',
        'invoice_id',
        'received_at',
        'amount',
        'allocated_amount',
        'is_capitation',
        'payment_method_id',
        'cashpoint_id',
        'reference',
        'notes',
        'received_by',
        'branch_id',
    ];

    protected $casts = [
        'received_at'      => 'date',
        'amount'           => 'decimal:2',
        'allocated_amount' => 'decimal:2',
        'is_capitation'    => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(HmoPlan::class, 'plan_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function cashPoint(): BelongsTo
    {
        return $this->belongsTo(CashPoint::class, 'cashpoint_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SponsorPaymentAllocation::class);
    }

    public function unallocated(): float
    {
        return max(0, round((float) $this->amount - (float) $this->allocated_amount, 2));
    }
}
