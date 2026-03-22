<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OphthalmologyPrescription extends Model
{
    protected $table = 'ophthalmology_prescriptions';

    protected $fillable = [
        'ophthalmology_record_id',
        'medication_name',
        'strength',
        'form',
        'eye',
        'frequency',
        'duration_days',
        'instructions',
    ];

    public function record()
    {
        return $this->belongsTo(OphthalmologyRecord::class, 'ophthalmology_record_id');
    }
}
