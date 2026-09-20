<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgressReport extends Model
{
    protected $fillable = ['admission_id', 'user_id', 'note', 'treatment_plan'];

    public function admission() { return $this->belongsTo(Admission::class); }
    public function user()      { return $this->belongsTo(User::class); }
}
