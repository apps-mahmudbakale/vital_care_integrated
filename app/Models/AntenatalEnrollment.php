<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalEnrollment extends Model
{
    use HasFactory, BranchAware;

    protected $fillable = [
        'user_id',
        'antenatal_package_id',
        'bill_ref',
        'lmp',
        'gravida',
        'parity',
        'current_pregnancy',
        'alive',
        'miscarriage',
        'indication',
        'start_date',
        'is_active',
        'completed_at',
        'branch_id',
    ];

    protected $casts = [
        'start_date' => 'date',
        'completed_at' => 'datetime',
        'is_active' => 'boolean',
        'lmp' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'user_id', 'user_id');
    }

    public function package()
    {
        return $this->belongsTo(AntenatalPackage::class, 'antenatal_package_id');
    }

    public function notes()
    {
        return $this->hasMany(AntenatalNote::class);
    }
    
    // Maybe we need usage logs later, but for now we can infer usage by counting billings/requests within enrollment period
}
