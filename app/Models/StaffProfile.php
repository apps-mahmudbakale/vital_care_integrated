<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffProfile extends Model
{
    protected $fillable = [
        'user_id', 'department_id', 'line_manager_id', 'employee_id', 'job_title', 'employment_type',
        'status', 'date_of_birth', 'gender', 'phone', 'address', 'state_of_origin',
        'nationality', 'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship',
        'hire_date', 'salary', 'bank_name', 'account_number', 'account_name', 'notes',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'hire_date'     => 'date',
        'salary'        => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function workExperiences(): HasMany
    {
        return $this->hasMany(StaffWorkExperience::class)->orderByDesc('start_date');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(StaffEducation::class)->orderByDesc('start_year');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class)->orderByDesc('created_at');
    }

    public function lineManager(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'line_manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(StaffProfile::class, 'line_manager_id');
    }

    public function getAgeAttribute(): ?string
    {
        return $this->date_of_birth ? $this->date_of_birth->diffInYears(now()) . ' yrs' : null;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active'     => 'success',
            'inactive'   => 'secondary',
            'suspended'  => 'warning',
            'terminated' => 'danger',
            default      => 'secondary',
        };
    }
}
