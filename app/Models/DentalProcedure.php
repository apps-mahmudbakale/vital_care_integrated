<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DentalProcedure extends Model
{
    protected $table = 'dental_procedures';

    protected $fillable = [
        'name',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function performedProcedures()
    {
        return $this->hasMany(DentalProcedurePerformed::class, 'procedure_id');
    }
}
