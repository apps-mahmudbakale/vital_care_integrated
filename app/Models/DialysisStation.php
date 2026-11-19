<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DialysisStation extends Model
{
    use BranchAware, HasFactory;

    protected $fillable = [
        'branch_id',
        'name',
        'code',
        'capacity',
        'active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'active' => 'boolean',
    ];

    public function sessions()
    {
        return $this->hasMany(DialysisSession::class, 'station_id');
    }

    public function getLabelAttribute(): string
    {
        return $this->code ? $this->name . ' (' . $this->code . ')' : $this->name;
    }
}
