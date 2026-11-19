<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FluidEntry extends Model
{
    public const ROUTES = [
        'oral' => 'Oral',
        'iv' => 'Intravenous',
        'ng' => 'Nasogastric',
        'other' => 'Other',
    ];

    protected $fillable = [
        'admission_id',
        'recorded_by',
        'recorded_at',
        'route',
        'intake_ml',
        'output_ml',
        'urine_ml',
        'vomit_ml',
        'drain_ml',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'intake_ml' => 'decimal:2',
        'output_ml' => 'decimal:2',
        'urine_ml' => 'decimal:2',
        'vomit_ml' => 'decimal:2',
        'drain_ml' => 'decimal:2',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
