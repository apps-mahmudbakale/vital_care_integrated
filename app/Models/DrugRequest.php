<?php

namespace App\Models;

use App\Traits\BranchAware;
use Illuminate\Database\Eloquent\Model;

class DrugRequest extends Model
{
    use BranchAware;

    protected $fillable = [
        'patient_id',
        'drug_id',
        'generic_id',
        'quantity',
        'fulfilled_quantity',
        'dosage',
        'frequency',
        'duration',
        'duration_unit',
        'notes',
        'status',
        'user_id',
        'bill_ref',
        'check_in_id',
        'store_id',
        'queue_entry_id',
        'branch_id',
        'antenatal_enrollment_id',
        'antenatal_visit_id',
    ];

    protected $casts = [
        'duration_unit' => 'string',
    ];

    public function getOutstandingQuantityAttribute(): int
    {
        return max(0, ($this->quantity ?? 0) - ($this->fulfilled_quantity ?? 0));
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
    
    public function generic()
    {
        return $this->belongsTo(DrugGeneric::class, 'generic_id');
    }

    public function drug()
    {
        return $this->belongsTo(Drug::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function queueEntry()
    {
        return $this->belongsTo(QueueEntry::class, 'queue_entry_id');
    }

    public function store()
    {
        return $this->belongsTo(PharmacyStore::class, 'store_id');
    }

    public function checkIn()
    {
        return $this->belongsTo(CheckIn::class);
    }

    public function antenatalEnrollment()
    {
        return $this->belongsTo(AntenatalEnrollment::class, 'antenatal_enrollment_id');
    }

    public function antenatalVisit()
    {
        return $this->belongsTo(AntenatalVisit::class, 'antenatal_visit_id');
    }

    public function batches()
    {
        // Get batches for the drug or for all drugs belonging to the generic
        $drugIds = $this->drug_id ? [$this->drug_id] : [];
        if ($this->generic && $this->generic->drugs->count() > 0) {
            $drugIds = $this->generic->drugs->pluck('id')->toArray();
        }

        if (empty($drugIds)) {
            return \App\Models\DrugBatch::whereRaw('1 = 0');
        }

        return \App\Models\DrugBatch::whereIn('drug_id', $drugIds);
    }

    public function isPaid(): bool
    {
        return app(\App\Services\Billing\BillingService::class)
            ->isSettled($this->bill_ref, 'pharmacy');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePackaged($query)
    {
        return $query->where('status', 'packaged');
    }

    public function scopePartiallyFulfilled($query)
    {
        return $query->where('status', 'partially_fulfilled');
    }

    public function scopeDone($query)
    {
        return $query->where('status', 'done');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPackaged(): bool
    {
        return $this->status === 'packaged';
    }

    public function isDone(): bool
    {
        return $this->status === 'done';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isPartiallyFulfilled(): bool
    {
        return $this->status === 'partially_fulfilled';
    }

    /**
     * Determine the effective status based on fulfilled vs requested quantity.
     */
    public function getEffectiveStatus(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        if ($this->fulfilled_quantity && $this->fulfilled_quantity >= ($this->quantity ?? 0)) {
            // Fully fulfilled -> awaiting collection
            return 'packaged';
        }

        if ($this->fulfilled_quantity && $this->fulfilled_quantity > 0) {
            // Some fulfilled, some outstanding
            return 'partially_fulfilled';
        }

        return 'pending';
    }

    public function refreshStatus(): void
    {
        $this->status = $this->getEffectiveStatus();
        $this->save(['status']);
    }

    public function sendPharmacyNotification(string $event): void
    {
        $pharmacyStaff = (new \App\Models\User)->pharmacyStaff();

        foreach ($pharmacyStaff as $staff) {
            if ($staff->id === auth()->id()) {
                continue; // Don't notify the actor
            }

            try {
                $staff->notify(new \App\Notifications\PharmacyNotification($this, $event));
            } catch (\Throwable $e) {
                \Log::warning('PharmacyNotification failed for user ' . $staff->id . ': ' . $e->getMessage());
            }
        }
    }

    public function getAvailableBatches($includeExpired = false): \Illuminate\Database\Eloquent\Collection
    {
        $query = \App\Models\DrugBatch::query();

        // Use the drug_id or generic_id to find relevant batches
        if ($this->generic && $this->generic->id) {
            $genericDrugIds = $this->generic->drugs->pluck('id')->toArray();
            $query->whereIn('drug_id', $genericDrugIds);
        } elseif ($this->drug_id) {
            $query->where('drug_id', $this->drug_id);
        }

        $query->where('quantity', '>', 0);

        if (!$includeExpired) {
            $query->where('expiry_date', '>', now());
        }

        return $query->orderBy('expiry_date', 'asc')->get();
    }

    public function getTotalAvailableQuantity(): int
    {
        // Calculate unexpired stock available for this request
        if ($this->generic && $this->generic->id) {
            $genericDrugIds = $this->generic->drugs->pluck('id')->toArray();
            return (int) \App\Models\DrugBatch::whereIn('drug_id', $genericDrugIds)
                ->where('quantity', '>', 0)
                ->where('expiry_date', '>', now())
                ->sum('quantity');
        }

        if ($this->drug_id) {
            return (int) \App\Models\DrugBatch::where('drug_id', $this->drug_id)
                ->where('quantity', '>', 0)
                ->where('expiry_date', '>', now())
                ->sum('quantity');
        }

        return 0;
    }
}
