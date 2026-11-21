<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Bed extends Model
{
    use HasFactory;

    protected $fillable = [
        'ward_id',
        'name',
        'price',
        'status',
    ];

    public function ward()
    {
        return $this->belongsTo(Ward::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function serviceItem(): MorphOne
    {
        return $this->morphOne(ServiceItem::class, 'serviceable');
    }

    protected static function booted(): void
    {
        static::created(function (Bed $item) {
            $item->serviceItem()->firstOrCreate(
                [],
                ['description' => $item->name, 'category' => 'bed']
            );
        });

        static::updated(function (Bed $item) {
            if ($item->isDirty('name')) {
                $item->serviceItem()->update(['description' => $item->name]);
            }
        });
    }
}
