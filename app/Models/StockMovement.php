<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $fillable = [
        'drug_batch_id',
        'consumable_batch_id',
        'drug_request_id',
        'consumable_request_id',
        'patient_id',
        'type',
        'quantity',
        'balance_after',
        'user_id',
        'reference',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'balance_after' => 'integer',
        'created_at' => 'datetime',
    ];

    public function drugBatch()
    {
        return $this->belongsTo(\App\Models\DrugBatch::class, 'drug_batch_id');
    }

    public function drugRequest()
    {
        return $this->belongsTo(\App\Models\DrugRequest::class, 'drug_request_id');
    }

    public function patient()
    {
        return $this->belongsTo(\App\Models\Patient::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
