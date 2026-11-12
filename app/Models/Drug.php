<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Drug extends Model
{
    use HasFactory, HasHmoPricing;

    protected $fillable = [
        'drug_category_id',
        'generic_id',
        'drug_form_id',
        'drug_uom_id',
        'manufacturer_id',
        'name',
        'price',
        'threshold',
        'weight',
        'is_active',
    ];

    public function getStockQuantityAttribute()
    {
        return $this->batches()->sum('quantity');
    }

    public function category()
    {
        return $this->belongsTo(DrugCategory::class, 'drug_category_id');
    }

    public function generic()
    {
        return $this->belongsTo(DrugGeneric::class, 'generic_id');
    }

    public function drugForm()
    {
        return $this->belongsTo(DrugForm::class, 'drug_form_id');
    }

    public function drugUom()
    {
        return $this->belongsTo(DrugUom::class, 'drug_uom_id');
    }

    public function manufacturer()
    {
        return $this->belongsTo(DrugManufacturer::class, 'manufacturer_id');
    }

    public function batches()
    {
        return $this->hasMany(DrugBatch::class);
    }

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Drug $drug) {
            $drug->serviceItem()->firstOrCreate(
                [],
                ['description' => $drug->name, 'category' => 'pharmacy']
            );
        });

        static::updated(function (Drug $drug) {
            if ($drug->isDirty('name')) {
                $drug->serviceItem()->update(['description' => $drug->name]);
            }
        });
    }
}
