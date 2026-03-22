<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DentalProcedurePerformed extends Model
{
    protected $table = 'dental_procedures_performed';

    protected $fillable = [
        'dental_record_id',
        'procedure_id',
        'tooth_number',
        'notes',
        'status',
    ];

    public function record()
    {
        return $this->belongsTo(DentalRecord::class, 'dental_record_id');
    }

    public function procedure()
    {
        return $this->belongsTo(DentalProcedure::class, 'procedure_id');
    }
}
