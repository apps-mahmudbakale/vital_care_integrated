<?php

namespace App\Models;

use App\Traits\RecordsAntenatalAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalPackage extends Model
{
    use HasFactory, RecordsAntenatalAudit;

    protected $fillable = [
        'name',
        'price',
        'description',
        'status',
        'created_by_id',
        'updated_by_id',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
    public function items()
    {
        return $this->hasMany(AntenatalPackageItem::class);
    }

    public function enrollments()
    {
        return $this->hasMany(AntenatalEnrollment::class);
    }
}
