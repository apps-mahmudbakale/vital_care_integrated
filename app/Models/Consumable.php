<?php

namespace App\Models;
 
use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
 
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

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Consumable $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'consumables']
            );
        });

        static::updated(function (Consumable $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
