<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureNote extends Model
{
    protected $fillable = ['procedure_order_id', 'user_id', 'note'];

    public function order() { return $this->belongsTo(ProcedureOrder::class, 'procedure_order_id'); }
    public function user()  { return $this->belongsTo(User::class); }
}
