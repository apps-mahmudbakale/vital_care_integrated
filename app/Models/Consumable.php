<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    protected $fillable = ['category_id', 'name', 'price', 'threshold', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function category() { return $this->belongsTo(ConsumableCategory::class, 'category_id'); }
    public function batches()  { return $this->hasMany(ConsumableBatch::class); }
    public function requests() { return $this->hasMany(ConsumableRequest::class); }
}
