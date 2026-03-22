<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OphthalmologyProcedurePerformed extends Model
{
    protected $table = 'ophthalmology_procedures_performed';

    protected $fillable = [
        'ophthalmology_record_id',
        'procedure_id',
        'notes',
        'status',
    ];

    public function record()
    {
        return $this->belongsTo(OphthalmologyRecord::class, 'ophthalmology_record_id');
    }

    public function procedure()
    {
        return $this->belongsTo(OphthalmologyProcedure::class, 'procedure_id');
    }
}
