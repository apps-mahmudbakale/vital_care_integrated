<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DentalPrescription extends Model
{
    protected $table = 'dental_prescriptions';

    protected $fillable = [
        'dental_record_id',
        'medication_name',
        'strength',
        'form',
        'frequency',
        'duration_days',
        'instructions',
    ];

    public function record()
    {
        return $this->belongsTo(DentalRecord::class, 'dental_record_id');
    }
}
