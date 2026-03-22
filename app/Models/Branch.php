<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Branch extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'code',
        'address',
        'phone',
        'email',
        'is_active',
        'hospital_number_prefix',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function settings()
    {
        return $this->hasOne(BranchSettings::class);
    }

    public function branchAwareRecordsExist(): bool
    {
        $tables = [
            'patients', 'admissions', 'check_ins', 'appointments',
            'lab_requests', 'radiology_requests', 'drug_requests',
            'consumable_requests', 'dialysis_sessions', 'procedure_orders',
            'antenatal_enrollments', 'billings',
        ];

        foreach ($tables as $table) {
            if (\DB::table($table)->where('branch_id', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
