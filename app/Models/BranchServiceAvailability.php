<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BranchServiceAvailability extends Model
{
    protected $table = 'branch_service_availability';

    protected $fillable = [
        'branch_id',
        'service_type',
        'service_id',
        'is_available',
        'branch_price',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'branch_price' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the service model instance
     */
    public function getService()
    {
        $serviceMap = [
            'drug' => Drug::class,
            'lab_test' => LabTest::class,
            'radiology_test' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
        ];

        if (!isset($serviceMap[$this->service_type])) {
            return null;
        }

        $modelClass = $serviceMap[$this->service_type];
        return $modelClass::find($this->service_id);
    }

    /**
     * Check if a service is available in a branch
     */
    public static function isAvailable($branchId, $serviceType, $serviceId)
    {
        return self::where('branch_id', $branchId)
            ->where('service_type', $serviceType)
            ->where('service_id', $serviceId)
            ->where('is_available', true)
            ->exists();
    }

    /**
     * Get price for a service in a branch (uses branch price if set, otherwise global)
     */
    public static function getPrice($branchId, $serviceType, $serviceId)
    {
        $availability = self::where('branch_id', $branchId)
            ->where('service_type', $serviceType)
            ->where('service_id', $serviceId)
            ->first();

        if ($availability && $availability->branch_price) {
            return $availability->branch_price;
        }

        // Fall back to global price
        $service = $availability?->getService();
        return $service?->price ?? 0;
    }
}
