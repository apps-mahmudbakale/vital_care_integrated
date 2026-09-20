<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyStore extends Model
{
    protected $fillable = ['name', 'location', 'branch_id'];

    public function branch()     { return $this->belongsTo(Branch::class); }
    public function drugBatches(){ return $this->hasMany(DrugBatch::class, 'store_id'); }
    public function drugRequests(){ return $this->hasMany(DrugRequest::class, 'store_id'); }
}
