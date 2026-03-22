<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PharmacyStore extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'location',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function drugBatches()
    {
        return $this->hasMany(DrugBatch::class, 'store_id');
    }

    public function consumableBatches()
    {
        return $this->hasMany(ConsumableBatch::class, 'store_id');
    }
}
