<?php

namespace App\Services;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackageItem;
use App\Models\Billing;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Models\User;

class AntenatalService
{
    public function checkCoverage($patientId, $serviceCategory, $serviceId)
    {
        // 1. Find active enrollment
        $enrollment = AntenatalEnrollment::where('user_id', $patientId)
            ->where('is_active', true)
            ->latest()
            ->first();

        if (!$enrollment) {
            return null; // Not enrolled
        }

        // 1.5 Check if enrollment is paid
        if ($enrollment->bill_ref) {
            $isPaid = Billing::where('bill_ref', $enrollment->bill_ref)
                ->where('status', \App\Models\Billing::STATUS_PAID)
                ->exists();
            
            if (!$isPaid) {
                return [
                    'covered' => false,
                    'reason' => 'unpaid_package',
                    'message' => 'Antenatal package has not been paid for.'
                ];
            }
        }

        // 2. Map Category to Model Class
        $modelClass = $this->getModelClassFromCategory($serviceCategory);
        if (!$modelClass) {
            return null; // Unknown category
        }

        // 3. Check if item is in package
        $packageItem = AntenatalPackageItem::where('antenatal_package_id', $enrollment->antenatal_package_id)
            ->where('itemable_type', $modelClass)
            ->where('itemable_id', $serviceId)
            ->first();

        if (!$packageItem) {
            return null; // Item not in package
        }

        // 4. Check usage limit
        if (is_null($packageItem->limit)) {
            return [
                'covered' => true,
                'package_name' => $enrollment->package->name,
                'usage' => 'unlimited'
            ];
        }

        // Count usage since enrollment start
        $usageCount = Billing::where('user_id', $patientId)
            ->where('service_id', $serviceId)
            ->where('service', 'like', $serviceCategory . ':%')
            ->where('created_at', '>=', $enrollment->start_date)
            ->count();

        if ($usageCount >= $packageItem->limit) {
            return [
                'covered' => false,
                'reason' => 'limit_exceeded',
                'limit' => $packageItem->limit,
                'usage' => $usageCount
            ];
        }

        return [
            'covered' => true,
            'package_name' => $enrollment->package->name,
            'usage' => $usageCount,
            'limit' => $packageItem->limit
        ];
    }

    private function getModelClassFromCategory($category)
    {
        return match($category) {
            'laboratory' => LabTest::class,
            'radiology' => RadiologyTest::class,
            'procedures', 'consultations' => Procedure::class, 
            'pharmacy' => Drug::class,
            default => null,
        };
    }
}
