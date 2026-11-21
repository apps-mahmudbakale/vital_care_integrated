<?php

namespace Database\Factories;

use App\Models\AntenatalPackage;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AntenatalEnrollment>
 */
class AntenatalEnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => function () {
                $branchId = session('active_branch_id') ?: Branch::factory()->create()->id;

                return Patient::factory()->create(['branch_id' => $branchId])->id;
            },
            // Transition column: must be a real users.id until billing moves to patient_id.
            'user_id' => User::factory(),
            'antenatal_package_id' => AntenatalPackage::factory(),
            'start_date' => now()->toDateString(),
            'lmp' => now()->subDays(60)->toDateString(),
            'gravida' => 1,
            'parity' => 0,
            'is_active' => true,
            'branch_id' => fn () => session('active_branch_id') ?: Branch::factory(),
        ];
    }
}
