<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableBatch extends Model
{
    protected $fillable = [
        'consumable_id',
        'store_id',
        'branch_id',
        'batch_number',
        'quantity',
        'expiry_date',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function consumable()
    {
        return $this->belongsTo(Consumable::class);
    }

    public function store()
    {
        return $this->belongsTo(PharmacyStore::class, 'store_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
