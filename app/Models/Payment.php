<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'billing_id',
        'bill_ref',
        'cashpoint_id',
        'paid_by',
        'plan_id',
        'payment_method',
        'payment_method_id',
        'paying_amount',
        'user_id',
        'notes',
    ];

    protected $casts = [
        'paying_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function billing()
    {
        return $this->belongsTo(Billing::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function cashPoint()
    {
        return $this->belongsTo(CashPoint::class, 'cashpoint_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(HmoPlan::class, 'plan_id');
    }

    /**
     * Display name for the payment method. payment_method historically stores
     * either a payment_methods id or a plain label, so numeric values are
     * resolved through the PaymentMethod table.
     */
    public function methodName(): ?string
    {
        $method = $this->payment_method;

        if ($method === null || $method === '') {
            return null;
        }

        if (is_numeric($method)) {
            return PaymentMethod::find((int) $method)?->name ?? (string) $method;
        }

        return (string) $method;
    }
}
