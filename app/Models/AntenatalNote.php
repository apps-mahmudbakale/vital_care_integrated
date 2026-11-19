<?php

namespace App\Models;

use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalNote extends Model
{
    use HasFactory, RecordsAntenatalAudit;

    protected $fillable = [
        'antenatal_enrollment_id',
        'antenatal_visit_id',
        'user_id',
        'created_by_id',
        'updated_by_id',
        'note',
        'complaint',
        'plan',
    ];

    public function enrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function visit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
