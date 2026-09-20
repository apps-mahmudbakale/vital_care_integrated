<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    protected $fillable = ['category_id', 'generic_id', 'name', 'price', 'threshold', 'weight', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function category() { return $this->belongsTo(DrugCategory::class, 'category_id'); }
    public function generic()  { return $this->belongsTo(DrugGeneric::class, 'generic_id'); }
    public function batches()  { return $this->hasMany(DrugBatch::class); }
    public function requests() { return $this->hasMany(DrugRequest::class); }
}
