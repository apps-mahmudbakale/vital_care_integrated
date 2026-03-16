<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntenatalPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'description',
        'status',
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
