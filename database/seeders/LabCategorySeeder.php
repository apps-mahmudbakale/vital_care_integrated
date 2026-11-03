<?php

namespace Database\Seeders;

use App\Models\LabCategory;
use Illuminate\Database\Seeder;

class LabCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Hematology',
            'Clinical Chemistry',
            'Microbiology',
            'Immunology/Serology',
            'Urinalysis',
            'Histopathology',
            'Blood Bank/Transfusion',
            'Hormones/Endocrinology',
            'Molecular Diagnostics',
            'Coagulation',
        ];

        foreach ($categories as $name) {
            LabCategory::firstOrCreate(['name' => $name]);
        }

        $this->command->info('✓ Lab categories seeded (' . count($categories) . ')');
    }
}
