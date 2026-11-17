<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugForm extends Model
{
    protected $table = 'drug_forms';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    public function drugs()
    {
        return $this->hasMany(Drug::class, 'drug_form_id');
    }
}
