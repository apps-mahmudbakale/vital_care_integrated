<?php

namespace Database\Seeders;

use App\Models\DrugCategory;
use Illuminate\Database\Seeder;

class DrugCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Analgesics',
            'Antibiotics',
            'Antimalarials',
            'Antihypertensives',
            'Antidiabetics',
            'Antacids',
            'Vitamins & Supplements',
            'Respiratory',
            'Gastrointestinal',
            'Cardiovascular',
            'Topical/Ophthalmic',
            'Contraceptives',
            'Antifungals',
            'Antivirals',
            'Vaccines',
        ];

        foreach ($categories as $name) {
            DrugCategory::firstOrCreate(['name' => $name]);
        }

        $this->command->info('✓ Drug categories seeded (' . count($categories) . ')');
    }
}
