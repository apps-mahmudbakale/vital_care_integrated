<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabTemplate extends Model
{
    protected $fillable = ['name'];

    public function items() { return $this->hasMany(LabTemplateItem::class, 'lab_template_id'); }
    public function tests() { return $this->hasMany(LabTest::class, 'template_id'); }
}
