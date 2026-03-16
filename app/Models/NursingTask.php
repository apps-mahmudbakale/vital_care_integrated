<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NursingTask extends Model
{
    protected $fillable = [
        'admission_id',
        'procedure_order_id',
        'task_description',
        'status',
        'due_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }
}
