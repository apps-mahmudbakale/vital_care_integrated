<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'branch_id'   => Branch::factory(),
            'hospital_no' => 'PT' . $this->faker->unique()->numberBetween(100000, 999999),
            'gender'      => $this->faker->randomElement(['Male', 'Female']),
            'date_of_birth' => $this->faker->date(),
        ];
    }
}
