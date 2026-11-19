<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AntenatalPackage>
 */
class AntenatalPackageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'ANC Package ' . $this->faker->unique()->numberBetween(1, 999999),
            'price' => 5000,
            'status' => true,
        ];
    }
}
