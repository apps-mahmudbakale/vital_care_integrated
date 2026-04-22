<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class LabTest extends Model
{
    use HasFactory, HasHmoPricing;

    protected $fillable = [
        'lab_category_id',
        'name',
        'price',
        'description',
        'template_id',
    ];

    public function template()
    {
        return $this->belongsTo(LabTemplate::class, 'template_id');
    }

    public function category()
    {
        return $this->belongsTo(LabCategory::class, 'lab_category_id');
    }

    public function parameters()
    {
        return $this->hasMany(LabTestParameter::class)->orderBy('sort_order', 'asc');
    }

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (LabTest $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'lab']
            );
        });

        static::updated(function (LabTest $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
