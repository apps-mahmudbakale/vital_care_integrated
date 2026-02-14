<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HmoPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $privatePlan = \App\Models\HmoPlan::updateOrCreate(
            ['name' => 'Private'],
            [
                'hmo_id' => null,
                'is_insurance' => false,
            ]
        );

        // Link existing patients to the Private plan if they don't have one
        \App\Models\Patient::whereNull('hmo_plan_id')->update(['hmo_plan_id' => $privatePlan->id]);
    }
}
