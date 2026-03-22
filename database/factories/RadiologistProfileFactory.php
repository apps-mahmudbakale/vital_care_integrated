<?php

namespace Database\Factories;

use App\Models\RadiologistProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\RadiologistProfile>
 */
class RadiologistProfileFactory extends Factory
{
    protected $model = RadiologistProfile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'is_active' => true,
        ];
    }
}
