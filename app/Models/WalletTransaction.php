<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasFactory;

    protected $table = 'wallet_transaction';

    protected $fillable = [
        'wallet_id',
        'transaction_type',
        'transaction_amount',
        'transaction_id',
        'cashpoint_id',
        'payment_method',
        'notes',
        'recorded_by',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function cashPoint()
    {
        return $this->belongsTo(\App\Models\CashPoint::class, 'cashpoint_id');
    }

    public function recordedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'recorded_by');
    }
}
