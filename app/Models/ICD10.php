<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ICD10 extends Model
{
    protected $table = 'icd10s';

    protected $fillable = ['name', 'number', 'group'];

    public function diagnoses() { return $this->hasMany(Diagnosis::class, 'icd_10_id'); }
}
