<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\HmoPlan>
 */
class HmoPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'         => 'Plan ' . $this->faker->unique()->word(),
            'is_insurance' => true,
            'is_default'   => false,
        ];
    }

    public function selfPay(): static
    {
        return $this->state(fn () => [
            'is_insurance' => false,
            'is_default'   => true,
        ]);
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
