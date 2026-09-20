<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DialysisSession extends Model
{
    protected $fillable = [
        'branch_id', 'patient_id', 'dialysis_id', 'user_id',
        'scheduled_at', 'started_at', 'ended_at', 'status', 'notes', 'amount_billed',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'started_at'   => 'datetime',
        'ended_at'     => 'datetime',
    ];

    public function patient()  { return $this->belongsTo(Patient::class); }
    public function dialysis() { return $this->belongsTo(Dialysis::class); }
    public function user()     { return $this->belongsTo(User::class); }
    public function branch()   { return $this->belongsTo(Branch::class); }
    public function notes()    { return $this->hasMany(DialysisNote::class); }
}
