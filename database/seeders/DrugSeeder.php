<?php

namespace Database\Seeders;

use App\Models\DrugCategory;
use App\Models\DrugGeneric;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DrugSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $drugs = [
            // Analgesics
            ['name' => 'Paracetamol 500mg Tablet', 'category' => 'Analgesics', 'generic' => 'Paracetamol', 'price' => 500, 'strength' => '500mg', 'unit' => 'Tablet', 'stock' => 1000],
            ['name' => 'Ibuprofen 400mg Tablet', 'category' => 'Analgesics', 'generic' => 'Ibuprofen', 'price' => 800, 'strength' => '400mg', 'unit' => 'Tablet', 'stock' => 800],
            ['name' => 'Diclofenac 50mg Tablet', 'category' => 'Analgesics', 'generic' => 'Paracetamol', 'price' => 600, 'strength' => '50mg', 'unit' => 'Tablet', 'stock' => 600],

            // Antibiotics
            ['name' => 'Amoxicillin 500mg Capsule', 'category' => 'Antibiotics', 'generic' => 'Amoxicillin', 'price' => 1200, 'strength' => '500mg', 'unit' => 'Capsule', 'stock' => 700],
            ['name' => 'Ciprofloxacin 500mg Tablet', 'category' => 'Antibiotics', 'generic' => 'Ciprofloxacin', 'price' => 1500, 'strength' => '500mg', 'unit' => 'Tablet', 'stock' => 600],
            ['name' => 'Metronidazole 400mg Tablet', 'category' => 'Antibiotics', 'generic' => 'Metronidazole', 'price' => 700, 'strength' => '400mg', 'unit' => 'Tablet', 'stock' => 700],
            ['name' => 'Azithromycin 500mg Tablet', 'category' => 'Antibiotics', 'generic' => 'Azithromycin', 'price' => 2500, 'strength' => '500mg', 'unit' => 'Tablet', 'stock' => 400],

            // Antimalarials
            ['name' => 'Artemether-Lumefantrine 20/120mg', 'category' => 'Antimalarials', 'generic' => 'Artemether-Lumefantrine', 'price' => 3000, 'strength' => '20/120mg', 'unit' => 'Tablet', 'stock' => 500],

            // Antihypertensives
            ['name' => 'Lisinopril 10mg Tablet', 'category' => 'Antihypertensives', 'generic' => 'Lisinopril', 'price' => 800, 'strength' => '10mg', 'unit' => 'Tablet', 'stock' => 500],
            ['name' => 'Amlodipine 5mg Tablet', 'category' => 'Antihypertensives', 'generic' => 'Amlodipine', 'price' => 700, 'strength' => '5mg', 'unit' => 'Tablet', 'stock' => 600],

            // Antidiabetics
            ['name' => 'Metformin 500mg Tablet', 'category' => 'Antidiabetics', 'generic' => 'Metformin', 'price' => 600, 'strength' => '500mg', 'unit' => 'Tablet', 'stock' => 700],
            ['name' => 'Glibenclamide 5mg Tablet', 'category' => 'Antidiabetics', 'generic' => 'Glibenclamide', 'price' => 500, 'strength' => '5mg', 'unit' => 'Tablet', 'stock' => 500],

            // Antacids
            ['name' => 'Omeprazole 20mg Capsule', 'category' => 'Antacids', 'generic' => 'Omeprazole', 'price' => 900, 'strength' => '20mg', 'unit' => 'Capsule', 'stock' => 600],

            // Vitamins
            ['name' => 'Vitamin C 500mg Tablet', 'category' => 'Vitamins & Supplements', 'generic' => 'Vitamin C', 'price' => 400, 'strength' => '500mg', 'unit' => 'Tablet', 'stock' => 1000],
            ['name' => 'Folic Acid 5mg Tablet', 'category' => 'Vitamins & Supplements', 'generic' => 'Folic Acid', 'price' => 300, 'strength' => '5mg', 'unit' => 'Tablet', 'stock' => 900],

            // Respiratory
            ['name' => 'Salbutamol Inhaler 100mcg', 'category' => 'Respiratory', 'generic' => 'Salbutamol', 'price' => 2500, 'strength' => '100mcg', 'unit' => 'Inhaler', 'stock' => 200],
            ['name' => 'Cetirizine 10mg Tablet', 'category' => 'Respiratory', 'generic' => 'Cetirizine', 'price' => 500, 'strength' => '10mg', 'unit' => 'Tablet', 'stock' => 700],

            // Cardiovascular
            ['name' => 'Atorvastatin 20mg Tablet', 'category' => 'Cardiovascular', 'generic' => 'Atorvastatin', 'price' => 1200, 'strength' => '20mg', 'unit' => 'Tablet', 'stock' => 400],

            // Contraceptives
            ['name' => 'Estradiol Tablet', 'category' => 'Contraceptives', 'generic' => 'Estradiol', 'price' => 1500, 'strength' => '', 'unit' => 'Tablet', 'stock' => 300],

            // Antifungals / Antivirals
            ['name' => 'Fluconazole 150mg Tablet', 'category' => 'Antifungals', 'generic' => 'Fluconazole', 'price' => 1800, 'strength' => '150mg', 'unit' => 'Tablet', 'stock' => 300],
            ['name' => 'Acyclovir 400mg Tablet', 'category' => 'Antivirals', 'generic' => 'Acyclovir', 'price' => 2000, 'strength' => '400mg', 'unit' => 'Tablet', 'stock' => 300],
        ];

        $now = now();
        $created = 0;
        $skipped = 0;

        foreach ($drugs as $d) {
            $category = DrugCategory::where('name', $d['category'])->first();
            $generic = DrugGeneric::where('name', $d['generic'])->where('category_id', $category?->id)->first();

            if (!$category || !$generic) {
                $this->command->warn('⚠ Category/Generic not found for: ' . $d['name']);
                $skipped++;
                continue;
            }

            $existing = DB::table('drugs')
                ->where('name', $d['name'])
                ->where('generic_id', $generic->id)
                ->first();
            if (!$existing) {
                DB::table('drugs')->insert([
                    'drug_category_id' => $category->id,
                    'generic_id' => $generic->id,
                    'name' => $d['name'],
                    'price' => $d['price'],
                    'threshold' => '100',
                    'strength' => $d['strength'],
                    'unit' => $d['unit'],
                    'stock_quantity' => $d['stock'],
                    'is_active' => true,
                    'status' => true,
                    'reorder_level' => 10,
                    'cost_price' => $d['price'],
                    'selling_price' => $d['price'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $created++;
                $this->command->info('✓ Created: ' . $d['name']);
            } else {
                $skipped++;
                $this->command->warn('⊘ Skipped (exists): ' . $d['name']);
            }
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' drugs');
        $this->command->info('  Skipped: ' . $skipped . ' drugs (already exist)');
    }
}
