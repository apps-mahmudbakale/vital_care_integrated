<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DialysisStation>
 */
class DialysisStationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => fn () => session('active_branch_id') ?: Branch::factory(),
            'name' => 'Station ' . fake()->unique()->lexify('?'),
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'capacity' => fake()->numberBetween(1, 8),
            'active' => true,
        ];
    }
}
