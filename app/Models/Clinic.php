<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    protected $fillable = ['name', 'location'];

    public function appointments()   { return $this->hasMany(Appointment::class); }
    public function checkIns()       { return $this->hasMany(CheckIn::class); }
    public function consultingRooms(){ return $this->hasMany(ConsultingRoom::class); }
}
