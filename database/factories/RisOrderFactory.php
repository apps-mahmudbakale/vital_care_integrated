<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\RadiologyCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RisOrder>
 */
class RisOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'radiology_category_id' => RadiologyCategory::factory(),
            'created_by' => User::factory(),
            'subject_name' => $this->faker->name(),
            'subject_dob' => $this->faker->date(),
            'subject_sex' => $this->faker->randomElement(['Male', 'Female']),
            'subject_phone' => $this->faker->phoneNumber(),
            'priority' => $this->faker->randomElement(['Routine', 'Urgent', 'STAT']),
            'status' => 'Pending',
            'referring_clinician' => $this->faker->optional()->name(),
            'referring_facility' => $this->faker->optional()->company(),
            'clinical_indication' => $this->faker->optional()->sentence(),
        ];
    }
}
