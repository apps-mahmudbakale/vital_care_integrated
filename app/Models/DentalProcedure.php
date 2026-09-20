<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DentalProcedure extends Model
{
    protected $fillable = ['name', 'description', 'price', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
