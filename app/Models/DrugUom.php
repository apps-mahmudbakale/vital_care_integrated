<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugUom extends Model
{
    protected $table = 'drug_uoms';

    protected $fillable = [
        'name',
        'abbreviation',
        'description',
        'is_active',
    ];

    public function drugs()
    {
        return $this->hasMany(Drug::class, 'drug_uom_id');
    }
}
