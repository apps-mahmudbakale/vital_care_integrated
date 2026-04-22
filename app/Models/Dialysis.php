<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Dialysis extends Model
{
    use HasHmoPricing;

    protected $table = 'dialysis';

    protected $fillable = [
        'name',
        'price',
        'description',
    ];

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Dialysis $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'dialysis']
            );
        });

        static::updated(function (Dialysis $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
