<?php

namespace Database\Factories;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Admission>
 */
class AdmissionFactory extends Factory
{
    protected $model = Admission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = app(\Faker\Generator::class);

        return [
            'patient_id' => Patient::factory(),
            'branch_id' => Branch::factory(),
            'status' => $faker->randomElement(['admitted', 'discharged']),
            'reason' => $faker->sentence(),
            'admitted_at' => $faker->dateTimeBetween('-30 days', 'now'),
            'discharged_at' => null,
        ];
    }
}
