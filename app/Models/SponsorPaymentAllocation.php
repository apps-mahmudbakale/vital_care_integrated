<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SponsorPaymentAllocation extends Model
{
    protected $fillable = [
        'sponsor_payment_id',
        'billing_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function sponsorPayment(): BelongsTo
    {
        return $this->belongsTo(SponsorPayment::class);
    }

    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class);
    }
}
