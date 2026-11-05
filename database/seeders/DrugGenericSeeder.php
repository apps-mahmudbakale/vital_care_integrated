<?php

namespace Database\Seeders;

use App\Models\DrugCategory;
use App\Models\DrugGeneric;
use Illuminate\Database\Seeder;

class DrugGenericSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $generics = [
            ['name' => 'Paracetamol', 'category' => 'Analgesics'],
            ['name' => 'Ibuprofen', 'category' => 'Analgesics'],
            ['name' => 'Amoxicillin', 'category' => 'Antibiotics'],
            ['name' => 'Ciprofloxacin', 'category' => 'Antibiotics'],
            ['name' => 'Artemether-Lumefantrine', 'category' => 'Antimalarials'],
            ['name' => 'Lisinopril', 'category' => 'Antihypertensives'],
            ['name' => 'Amlodipine', 'category' => 'Antihypertensives'],
            ['name' => 'Metformin', 'category' => 'Antidiabetics'],
            ['name' => 'Glibenclamide', 'category' => 'Antidiabetics'],
            ['name' => 'Omeprazole', 'category' => 'Antacids'],
            ['name' => 'Vitamin C', 'category' => 'Vitamins & Supplements'],
            ['name' => 'Folic Acid', 'category' => 'Vitamins & Supplements'],
            ['name' => 'Salbutamol', 'category' => 'Respiratory'],
            ['name' => 'Cetirizine', 'category' => 'Respiratory'],
            ['name' => 'Metronidazole', 'category' => 'Antibiotics'],
            ['name' => 'Azithromycin', 'category' => 'Antibiotics'],
            ['name' => 'Atorvastatin', 'category' => 'Cardiovascular'],
            ['name' => 'Estradiol', 'category' => 'Contraceptives'],
            ['name' => 'Fluconazole', 'category' => 'Antifungals'],
            ['name' => 'Acyclovir', 'category' => 'Antivirals'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($generics as $g) {
            $category = DrugCategory::where('name', $g['category'])->first();
            if (!$category) {
                $this->command->warn('⚠ Category not found: ' . $g['category']);
                $skipped++;
                continue;
            }

            $existing = DrugGeneric::where('name', $g['name'])->where('category_id', $category->id)->first();
            if (!$existing) {
                DrugGeneric::create([
                    'name' => $g['name'],
                    'category_id' => $category->id,
                ]);
                $created++;
                $this->command->info('✓ Created generic: ' . $g['name']);
            } else {
                $skipped++;
                $this->command->warn('⊘ Skipped (exists): ' . $g['name']);
            }
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' drug generics');
        $this->command->info('  Skipped: ' . $skipped . ' drug generics (already exist)');
    }
}
