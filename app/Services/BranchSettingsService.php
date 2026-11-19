<?php

namespace App\Services;

use App\Models\BranchSettings;
use App\Settings\SystemSettings;

class BranchSettingsService
{
    /**
     * Resolve settings for a branch, merging branch overrides over system defaults.
     * Returns an object with the same interface as SystemSettings.
     */
    public static function resolve(?int $branchId): object
    {
        $system = app(SystemSettings::class);

        if (!$branchId) {
            return $system;
        }

        $branch = BranchSettings::where('branch_id', $branchId)->first();

        if (!$branch) {
            return $system;
        }

        // Build a plain object merging branch overrides over system defaults
        $merged = clone $system;

        $overridable = [
            'show_laboratory', 'show_pharmacy', 'show_radiology',
            'show_billing', 'show_admission', 'show_appointments',
            'show_antenatal', 'show_dialysis', 'show_medical_reports',
            'clinic_type', 'auto_checkin', 'billing_mode',
        ];

        foreach ($overridable as $key) {
            if (!is_null($branch->$key)) {
                $merged->$key = $branch->$key;
            }
        }

        return $merged;
    }
}
