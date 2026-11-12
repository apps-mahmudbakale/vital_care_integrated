<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrugManufacturer extends Model
{
    protected $table = 'drug_manufacturers';

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    public function drugs()
    {
        return $this->hasMany(Drug::class, 'manufacturer_id');
    }
}
