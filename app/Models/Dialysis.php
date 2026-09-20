<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dialysis extends Model
{
    protected $fillable = ['name', 'price', 'description'];

    public function sessions() { return $this->hasMany(DialysisSession::class); }
}
