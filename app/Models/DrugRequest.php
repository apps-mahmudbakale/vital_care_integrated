<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugRequest extends Model
{
    protected $fillable = [
        'branch_id', 'patient_id', 'drug_id', 'quantity', 'dosage',
        'instruction', 'status', 'user_id', 'bill_ref', 'store_id',
        'frequency', 'duration', 'duration_unit', 'notes', 'check_in_id', 'generic_id',
    ];

    public function patient()  { return $this->belongsTo(Patient::class); }
    public function drug()     { return $this->belongsTo(Drug::class); }
    public function generic()  { return $this->belongsTo(DrugGeneric::class, 'generic_id'); }
    public function store()    { return $this->belongsTo(PharmacyStore::class, 'store_id'); }
    public function user()     { return $this->belongsTo(User::class); }
    public function checkIn()  { return $this->belongsTo(CheckIn::class); }
    public function branch()   { return $this->belongsTo(Branch::class); }
}
