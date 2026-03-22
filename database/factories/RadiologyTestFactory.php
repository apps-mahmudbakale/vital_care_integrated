<?php

namespace Database\Factories;

use App\Models\RadiologyCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RadiologyTest>
 */
class RadiologyTestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'radiology_category_id' => RadiologyCategory::factory(),
            'name' => $this->faker->words(3, true),
            'price' => $this->faker->numberBetween(5000, 50000),
            'description' => $this->faker->optional()->sentence(),
            'template' => $this->faker->optional()->text(),
        ];
    }
}
