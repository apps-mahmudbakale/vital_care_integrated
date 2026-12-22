<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;

class ConsumableRequest extends Model
{
    use BranchAware;

    protected $fillable = [
        'patient_id',
        'consumable_id',
        'batch_id',
        'quantity',
        'status',
        'bill_ref',
        'user_id',
        'store_id',
        'check_in_id',
        'procedure_order_id',
        'dialysis_session_id',
        'notes',
        'cancellation_reason',
        'branch_id',
        'queue_entry_id',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function consumable()
    {
        return $this->belongsTo(Consumable::class);
    }

    public function batch()
    {
        return $this->belongsTo(ConsumableBatch::class, 'batch_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function store()
    {
        return $this->belongsTo(PharmacyStore::class, 'store_id');
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function procedureOrder()
    {
        return $this->belongsTo(ProcedureOrder::class);
    }

    public function dialysisSession()
    {
        return $this->belongsTo(DialysisSession::class, 'dialysis_session_id');
    }

    public function isPaid(): bool
    {
        return app(\App\Services\Billing\BillingService::class)
            ->isSettled($this->bill_ref, 'consumable');
    }
    public function queueEntry()
    {
        return $this->belongsTo(QueueEntry::class);
    }
}
