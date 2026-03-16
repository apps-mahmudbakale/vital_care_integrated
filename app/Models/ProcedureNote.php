<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureNote extends Model
{
    protected $fillable = [
        'procedure_order_id',
        'user_id',
        'note',
    ];

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
