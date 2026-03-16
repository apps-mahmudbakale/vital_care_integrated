<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureChecklistItem extends Model
{
    protected $fillable = [
        'procedure_order_id',
        'description',
        'is_checked',
        'checked_by_user_id',
        'checked_at',
    ];

    protected $casts = [
        'is_checked' => 'boolean',
        'checked_at' => 'datetime',
    ];

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }

    public function checkedByUser()
    {
        return $this->belongsTo(User::class, 'checked_by_user_id');
    }
}
