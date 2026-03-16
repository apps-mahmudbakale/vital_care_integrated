<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AntenatalNote extends Model
{
    protected $fillable = [
        'antenatal_enrollment_id',
        'user_id',
        'note',
    ];

    public function enrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
