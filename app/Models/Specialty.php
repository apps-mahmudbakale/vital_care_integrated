<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Specialty extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'follow_up_price',
    ];

    public function templates()
    {
        return $this->hasMany(ConsultationTemplate::class);
    }

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Specialty $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'consultation']
            );
        });

        static::updated(function (Specialty $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
