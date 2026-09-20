<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AntenatalEnrollment extends Model
{
    protected $fillable = [
        'branch_id', 'user_id', 'antenatal_package_id', 'bill_ref',
        'lmp', 'gravida', 'parity', 'current_pregnancy', 'alive',
        'miscarriage', 'indication', 'start_date', 'is_active', 'completed_at',
    ];

    protected $casts = [
        'lmp'          => 'date',
        'start_date'   => 'date',
        'completed_at' => 'datetime',
        'is_active'    => 'boolean',
    ];

    public function package() { return $this->belongsTo(AntenatalPackage::class, 'antenatal_package_id'); }
    public function notes()   { return $this->hasMany(AntenatalNote::class); }
    public function user()    { return $this->belongsTo(User::class); }
    public function branch()  { return $this->belongsTo(Branch::class); }
}
