<?php

namespace App\Models;
 
use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Model;
 
class Dialysis extends Model
{
    use HasHmoPricing;

    protected $table = 'dialysis';

    protected $fillable = [
        'name',
        'price',
        'description',
    ];
}
