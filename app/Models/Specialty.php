<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialty extends Model
{
    protected $fillable = ['name', 'price', 'follow_up_price'];

    public function appointments()        { return $this->hasMany(Appointment::class); }
    public function checkIns()            { return $this->hasMany(CheckIn::class); }
    public function consultationTemplates(){ return $this->hasMany(ConsultationTemplate::class); }
}
