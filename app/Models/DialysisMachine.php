<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DialysisMachine extends Model
{
    use BranchAware, HasFactory;

    protected $fillable = [
        'branch_id',
        'serial_no',
        'description',
        'status',
    ];

    public function sessions()
    {
        return $this->hasMany(DialysisSession::class, 'machine_id');
    }

    public function getLabelAttribute(): string
    {
        return $this->description
            ? $this->serial_no . ' — ' . $this->description
            : $this->serial_no;
    }
}
