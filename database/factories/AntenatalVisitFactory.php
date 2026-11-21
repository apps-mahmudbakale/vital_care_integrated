<?php

namespace Database\Factories;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalVisit;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AntenatalVisit>
 */
class AntenatalVisitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'antenatal_enrollment_id' => AntenatalEnrollment::factory(),
            // Derived from the enrollment after it has been created (see configure()).
            'patient_id' => null,
            'branch_id' => fn () => session('active_branch_id') ?: Branch::factory(),
            'visit_date' => now(),
            'status' => AntenatalVisit::STATUS_DRAFT,
            'weight_kg' => 65.5,
            'systolic' => 120,
            'diastolic' => 80,
            'pulse' => 78,
            'temperature' => 36.8,
            'fundal_height_cm' => 24,
            'fetal_heart_rate' => 140,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (AntenatalVisit $visit) {
            if ($visit->antenatal_enrollment_id && !$visit->patient_id) {
                $enrollment = AntenatalEnrollment::withoutGlobalScopes()->find($visit->antenatal_enrollment_id);
                $visit->patient_id = $enrollment?->patient_id;
                $visit->branch_id ??= $enrollment?->branch_id;
            }
        });
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => AntenatalVisit::STATUS_COMPLETED]);
    }
}
