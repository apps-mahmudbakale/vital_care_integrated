<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffEducation extends Model
{
    protected $table = 'staff_educations';

    protected $fillable = [
        'staff_profile_id', 'institution', 'degree',
        'field_of_study', 'start_year', 'end_year', 'is_current',
    ];

    protected $casts = [
        'is_current' => 'boolean',
    ];

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }
}
