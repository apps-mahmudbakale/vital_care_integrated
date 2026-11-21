<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DialysisMachine>
 */
class DialysisMachineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => fn () => session('active_branch_id') ?: Branch::factory(),
            'serial_no' => 'DM-' . fake()->unique()->numerify('######'),
            'description' => fake()->optional()->word(),
            'status' => 'active',
        ];
    }
}
