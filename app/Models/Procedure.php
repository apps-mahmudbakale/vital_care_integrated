<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Procedure extends Model
{
    use HasFactory, HasHmoPricing;

    protected $fillable = [
        'procedure_category_id',
        'name',
        'price',
        'description',
    ];

    public function category()
    {
        return $this->belongsTo(ProcedureCategory::class, 'procedure_category_id');
    }

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Procedure $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'procedures']
            );
        });

        static::updated(function (Procedure $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
