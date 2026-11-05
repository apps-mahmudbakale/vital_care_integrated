<?php

namespace Database\Seeders;

use App\Models\ProcedureCategory;
use Illuminate\Database\Seeder;

class ProcedureCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'General Surgery',
            'Obstetrics & Gynecology',
            'Pediatrics',
            'Orthopedics',
            'Ophthalmology',
            'ENT',
            'Dental',
            'Cardiology',
            'Minor Procedures',
        ];

        foreach ($categories as $name) {
            ProcedureCategory::firstOrCreate(['name' => $name]);
        }

        $this->command->info('✓ Procedure categories seeded (' . count($categories) . ')');
    }
}
