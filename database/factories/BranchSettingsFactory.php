<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BranchSettings;
use Illuminate\Database\Eloquent\Factories\Factory;

class BranchSettingsFactory extends Factory
{
    protected $model = BranchSettings::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'show_laboratory' => true,
            'show_pharmacy' => true,
            'show_radiology' => true,
            'show_billing' => true,
            'show_admission' => true,
            'show_appointments' => true,
            'clinic_type' => 'general',
            'auto_checkin' => false,
            'ris_mode_enabled' => false,
            'show_antenatal' => false,
        ];
    }
}
