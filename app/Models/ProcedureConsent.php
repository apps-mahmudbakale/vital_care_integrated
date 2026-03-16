<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcedureConsent extends Model
{
    protected $fillable = [
        'procedure_order_id',
        'signed_by',
        'relationship',
        'signature_path',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }
}
