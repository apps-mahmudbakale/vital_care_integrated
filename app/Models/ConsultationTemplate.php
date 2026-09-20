<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsultationTemplate extends Model
{
    protected $fillable = ['specialty_id', 'name', 'content'];

    public function specialty() { return $this->belongsTo(Specialty::class); }
}
