<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumableRequest extends Model
{
    protected $fillable = [
        'branch_id', 'patient_id', 'consumable_id', 'quantity', 'status',
        'bill_ref', 'user_id', 'store_id', 'check_in_id', 'notes', 'procedure_order_id',
    ];

    public function patient()    { return $this->belongsTo(Patient::class); }
    public function consumable() { return $this->belongsTo(Consumable::class); }
    public function user()       { return $this->belongsTo(User::class); }
    public function checkIn()    { return $this->belongsTo(CheckIn::class); }
    public function branch()     { return $this->belongsTo(Branch::class); }
}
