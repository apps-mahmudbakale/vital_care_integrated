<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Dialysis>
 */
class DialysisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Dialysis Session — ' . fake()->unique()->word(),
            'price' => fake()->randomFloat(2, 20000, 90000),
            'description' => fake()->sentence(),
        ];
    }
}
