<?php

namespace App\Models;
 
use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Model;
 
class Consumable extends Model
{
    use HasHmoPricing;
    protected $fillable = [
        'category_id',
        'name',
        'price',
        'threshold',
        'is_active',
    ];

    public function category()
    {
        return $this->belongsTo(ConsumableCategory::class, 'category_id');
    }

    public function batches()
    {
        return $this->hasMany(ConsumableBatch::class);
    }

    public function getStockQuantityAttribute()
    {
        return $this->batches()->sum('quantity');
    }
}
