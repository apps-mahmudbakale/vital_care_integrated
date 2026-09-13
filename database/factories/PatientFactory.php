<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = app(\Faker\Generator::class);
        $gender = $faker->randomElement(['male', 'female']);

        return [
            'user_id' => User::factory(),
            'branch_id' => Branch::factory(),
            'hospital_no' => $faker->unique()->numerify('HOS-#####'),
            'phone' => $faker->phoneNumber(),
            'date_of_birth' => $faker->dateTimeBetween('-80 years', '-18 years'),
            'gender' => $gender,
            'marital_status' => $faker->randomElement(['single', 'married', 'divorced', 'widowed']),
            'residential_address' => $faker->address(),
        ];
    }
}
