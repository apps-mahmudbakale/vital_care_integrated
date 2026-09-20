<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabParameter extends Model
{
    protected $fillable = ['name'];

    public function templateItems() { return $this->hasMany(LabTemplateItem::class, 'lab_parameter_id'); }
}
