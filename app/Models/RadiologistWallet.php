<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiologistWallet extends Model
{
    protected $fillable = [
        'radiologist_profile_id',
        'balance',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function radiologistProfile()
    {
        return $this->belongsTo(RadiologistProfile::class);
    }

    public function credit($amount)
    {
        $this->balance += $amount;
        $this->save();
    }

    public function debit($amount)
    {
        if ($this->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }
        $this->balance -= $amount;
        $this->save();
    }
}
