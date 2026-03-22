<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OphthalmologyProcedure extends Model
{
    protected $table = 'ophthalmology_procedures';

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
        return $this->hasMany(OphthalmologyProcedurePerformed::class, 'procedure_id');
    }
}
