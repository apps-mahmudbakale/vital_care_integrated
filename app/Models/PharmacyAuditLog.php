<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PharmacyAuditLog extends Model
{
    protected $table = 'pharmacy_audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'entity_type',
        'entity_id',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
