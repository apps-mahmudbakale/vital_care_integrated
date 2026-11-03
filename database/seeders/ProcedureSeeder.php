<?php

namespace Database\Seeders;

use App\Models\Procedure;
use App\Models\ProcedureCategory;
use Illuminate\Database\Seeder;

class ProcedureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $procedures = [
            // General Surgery
            ['name' => 'Appendectomy', 'category' => 'General Surgery', 'price' => 150000, 'description' => 'Surgical removal of the appendix'],
            ['name' => 'Hernia Repair', 'category' => 'General Surgery', 'price' => 120000, 'description' => 'Repair of abdominal or inguinal hernia'],
            ['name' => 'Circumcision', 'category' => 'General Surgery', 'price' => 40000, 'description' => 'Surgical removal of the foreskin'],
            ['name' => 'Lump Excision', 'category' => 'General Surgery', 'price' => 60000, 'description' => 'Excision of skin or subcutaneous lump'],

            // Obstetrics & Gynecology
            ['name' => 'Caesarean Section', 'category' => 'Obstetrics & Gynecology', 'price' => 250000, 'description' => 'Surgical delivery of a baby'],
            ['name' => 'Dilation & Curettage (D&C)', 'category' => 'Obstetrics & Gynecology', 'price' => 80000, 'description' => 'Dilation and curettage of the uterus'],
            ['name' => 'Tubal Ligation', 'category' => 'Obstetrics & Gynecology', 'price' => 100000, 'description' => 'Female sterilization procedure'],

            // Pediatrics
            ['name' => 'Pediatric Circumcision', 'category' => 'Pediatrics', 'price' => 35000, 'description' => 'Circumcision for male children'],

            // Orthopedics
            ['name' => 'Closed Fracture Reduction', 'category' => 'Orthopedics', 'price' => 90000, 'description' => 'Non-surgical realignment of fractured bone'],
            ['name' => 'Joint Aspiration', 'category' => 'Orthopedics', 'price' => 45000, 'description' => 'Removal of fluid from a joint'],

            // Ophthalmology
            ['name' => 'Cataract Surgery', 'category' => 'Ophthalmology', 'price' => 200000, 'description' => 'Removal of cataract and lens implantation'],
            ['name' => 'Glaucoma Surgery', 'category' => 'Ophthalmology', 'price' => 180000, 'description' => 'Surgical treatment for glaucoma'],

            // ENT
            ['name' => 'Tonsillectomy', 'category' => 'ENT', 'price' => 120000, 'description' => 'Surgical removal of tonsils'],
            ['name' => 'Adenoidectomy', 'category' => 'ENT', 'price' => 100000, 'description' => 'Surgical removal of adenoids'],

            // Dental
            ['name' => 'Tooth Extraction', 'category' => 'Dental', 'price' => 20000, 'description' => 'Extraction of a tooth'],
            ['name' => 'Dental Filling', 'category' => 'Dental', 'price' => 15000, 'description' => 'Dental restoration/filling'],

            // Minor Procedures
            ['name' => 'Wound Suturing', 'category' => 'Minor Procedures', 'price' => 25000, 'description' => 'Suturing of lacerated wound'],
            ['name' => 'Incision & Drainage (I&D)', 'category' => 'Minor Procedures', 'price' => 30000, 'description' => 'Incision and drainage of abscess'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($procedures as $p) {
            $category = ProcedureCategory::where('name', $p['category'])->first();
            if (!$category) {
                $this->command->warn('⚠ Category not found: ' . $p['category']);
                $skipped++;
                continue;
            }

            $existing = Procedure::where('name', $p['name'])->where('procedure_category_id', $category->id)->first();
            if (!$existing) {
                Procedure::create([
                    'procedure_category_id' => $category->id,
                    'name' => $p['name'],
                    'price' => $p['price'],
                    'description' => $p['description'],
                ]);
                $created++;
                $this->command->info('✓ Created: ' . $p['name']);
            } else {
                $skipped++;
                $this->command->warn('⊘ Skipped (exists): ' . $p['name']);
            }
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' procedures');
        $this->command->info('  Skipped: ' . $skipped . ' procedures (already exist)');
    }
}
