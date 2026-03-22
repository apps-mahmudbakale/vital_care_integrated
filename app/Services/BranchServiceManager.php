<?php

namespace App\Services;

use App\Models\BranchServiceAvailability;
use App\Models\Drug;
use App\Models\LabTest;
use App\Models\RadiologyTest;
use App\Models\Procedure;
use App\Models\Consumable;
use App\Models\DrugBatch;
use App\Models\ConsumableBatch;

class BranchServiceManager
{
    /**
     * Get available services for a branch
     */
    public static function getAvailableServices($branchId, $serviceType)
    {
        $availableIds = BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', $serviceType)
            ->where('is_available', true)
            ->pluck('service_id')
            ->toArray();

        $modelMap = [
            'drug' => Drug::class,
            'lab_test' => LabTest::class,
            'radiology_test' => RadiologyTest::class,
            'procedure' => Procedure::class,
            'consumable' => Consumable::class,
        ];

        if (!isset($modelMap[$serviceType])) {
            return collect();
        }

        $modelClass = $modelMap[$serviceType];
        return $modelClass::whereIn('id', $availableIds)->get();
    }

    /**
     * Check if a service is available in a branch
     */
    public static function isServiceAvailable($branchId, $serviceType, $serviceId)
    {
        return BranchServiceAvailability::isAvailable($branchId, $serviceType, $serviceId);
    }

    /**
     * Get branch-specific price for a service
     */
    public static function getServicePrice($branchId, $serviceType, $serviceId)
    {
        return BranchServiceAvailability::getPrice($branchId, $serviceType, $serviceId);
    }

    /**
     * Get available inventory for a drug in a branch
     */
    public static function getAvailableDrugStock($branchId, $drugId)
    {
        return DrugBatch::where('branch_id', $branchId)
            ->where('drug_id', $drugId)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date', 'asc')
            ->get();
    }

    /**
     * Get available inventory for a consumable in a branch
     */
    public static function getAvailableConsumableStock($branchId, $consumableId)
    {
        return ConsumableBatch::where('branch_id', $branchId)
            ->where('consumable_id', $consumableId)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date', 'asc')
            ->get();
    }

    /**
     * Get total stock for a drug in a branch
     */
    public static function getDrugStockQuantity($branchId, $drugId)
    {
        return DrugBatch::where('branch_id', $branchId)
            ->where('drug_id', $drugId)
            ->where('expiry_date', '>', now())
            ->sum('quantity');
    }

    /**
     * Get total stock for a consumable in a branch
     */
    public static function getConsumableStockQuantity($branchId, $consumableId)
    {
        return ConsumableBatch::where('branch_id', $branchId)
            ->where('consumable_id', $consumableId)
            ->where('expiry_date', '>', now())
            ->sum('quantity');
    }

    /**
     * Enable a service for a branch
     */
    public static function enableService($branchId, $serviceType, $serviceId, $price = null)
    {
        return BranchServiceAvailability::updateOrCreate(
            [
                'branch_id' => $branchId,
                'service_type' => $serviceType,
                'service_id' => $serviceId,
            ],
            [
                'is_available' => true,
                'branch_price' => $price,
            ]
        );
    }

    /**
     * Disable a service for a branch
     */
    public static function disableService($branchId, $serviceType, $serviceId)
    {
        return BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', $serviceType)
            ->where('service_id', $serviceId)
            ->update(['is_available' => false]);
    }

    /**
     * Set branch-specific price for a service
     */
    public static function setServicePrice($branchId, $serviceType, $serviceId, $price)
    {
        return BranchServiceAvailability::updateOrCreate(
            [
                'branch_id' => $branchId,
                'service_type' => $serviceType,
                'service_id' => $serviceId,
            ],
            [
                'branch_price' => $price,
                'is_available' => true,
            ]
        );
    }
}
