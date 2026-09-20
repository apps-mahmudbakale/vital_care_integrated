<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabTest extends Model
{
    protected $fillable = ['lab_category_id', 'name', 'price', 'description', 'template_id'];

    public function category()  { return $this->belongsTo(LabCategory::class, 'lab_category_id'); }
    public function template()  { return $this->belongsTo(LabTemplate::class, 'template_id'); }
    public function requests()  { return $this->hasMany(LabRequest::class, 'test_id'); }
}
