<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'billing_id',
        'bill_ref',
        'cashpoint_id',
        'payment_method',
        'payment_method_id',
        'paying_amount',
        'user_id',
        'notes',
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
}
