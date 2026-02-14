<?php

namespace App\Models;

use App\Traits\HasHmoPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Procedure extends Model
{
    use HasFactory, HasHmoPricing;

    protected $fillable = [
        'procedure_category_id',
        'name',
        'price',
        'description',
        'template',
    ];

    public function category()
    {
        return $this->belongsTo(ProcedureCategory::class, 'procedure_category_id');
    }
}
