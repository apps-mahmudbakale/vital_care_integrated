<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Dialysis extends Model
{
    use HasHmoPricing, HasFactory;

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

    public function sessions()
    {
        return $this->hasMany(DialysisSession::class);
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
