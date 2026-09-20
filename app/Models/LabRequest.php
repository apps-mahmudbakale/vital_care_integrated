<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabRequest extends Model
{
    protected $fillable = [
        'branch_id', 'patient_id', 'test_id', 'user_id', 'request_note',
        'request_ref', 'priority', 'status', 'specimen_received_at', 'findings',
    ];

    protected $casts = ['specimen_received_at' => 'datetime'];

    public function patient() { return $this->belongsTo(Patient::class); }
    public function test()    { return $this->belongsTo(LabTest::class, 'test_id'); }
    public function user()    { return $this->belongsTo(User::class); }
    public function branch()  { return $this->belongsTo(Branch::class); }
}
