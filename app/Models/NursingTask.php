<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NursingTask extends Model
{
    protected $fillable = ['admission_id', 'task_description', 'status', 'due_at', 'procedure_order_id'];

    protected $casts = ['due_at' => 'datetime'];

    public function admission() { return $this->belongsTo(Admission::class); }
}
