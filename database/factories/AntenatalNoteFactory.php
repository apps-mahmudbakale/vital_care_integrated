<?php

namespace Database\Factories;

use App\Models\AntenatalEnrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AntenatalNote>
 */
class AntenatalNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'antenatal_enrollment_id' => AntenatalEnrollment::factory(),
            'user_id' => User::factory(),
            'note' => $this->faker->sentence(),
        ];
    }
}
