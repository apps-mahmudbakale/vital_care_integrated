<?php

namespace Database\Seeders;

use App\Models\LabCategory;
use App\Models\LabTest;
use Illuminate\Database\Seeder;

class LabTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tests = [
            // Hematology
            ['name' => 'Full Blood Count (FBC)', 'category' => 'Hematology', 'price' => 5000, 'description' => 'Complete blood count including WBC, RBC, hemoglobin, hematocrit, platelets'],
            ['name' => 'Blood Grouping & Rhesus', 'category' => 'Hematology', 'price' => 3000, 'description' => 'ABO blood group and Rh factor determination'],
            ['name' => 'Genotype', 'category' => 'Hematology', 'price' => 4000, 'description' => 'Hemoglobin electrophoresis genotype test'],
            ['name' => 'ESR', 'category' => 'Hematology', 'price' => 2500, 'description' => 'Erythrocyte sedimentation rate'],
            ['name' => 'Packed Cell Volume (PCV)', 'category' => 'Hematology', 'price' => 2000, 'description' => 'Hematocrit measurement'],
            ['name' => 'Peripheral Blood Film', 'category' => 'Hematology', 'price' => 3500, 'description' => 'Microscopic examination of blood smear'],

            // Clinical Chemistry
            ['name' => 'Fasting Blood Sugar (FBS)', 'category' => 'Clinical Chemistry', 'price' => 3500, 'description' => 'Blood glucose after fasting'],
            ['name' => 'Random Blood Sugar (RBS)', 'category' => 'Clinical Chemistry', 'price' => 3000, 'description' => 'Random blood glucose test'],
            ['name' => 'HbA1c', 'category' => 'Clinical Chemistry', 'price' => 8000, 'description' => 'Glycated hemoglobin test'],
            ['name' => 'Lipid Profile', 'category' => 'Clinical Chemistry', 'price' => 8000, 'description' => 'Cholesterol, triglycerides, HDL, LDL'],
            ['name' => 'Liver Function Test (LFT)', 'category' => 'Clinical Chemistry', 'price' => 10000, 'description' => 'ALT, AST, ALP, bilirubin, total protein, albumin'],
            ['name' => 'Renal Function Test / U&E', 'category' => 'Clinical Chemistry', 'price' => 8000, 'description' => 'Urea, electrolytes, creatinine'],
            ['name' => 'Uric Acid', 'category' => 'Clinical Chemistry', 'price' => 4000, 'description' => 'Serum uric acid level'],
            ['name' => 'Creatine Kinase (CK)', 'category' => 'Clinical Chemistry', 'price' => 6000, 'description' => 'Creatine kinase enzyme test'],

            // Microbiology
            ['name' => 'Urine Culture & Sensitivity', 'category' => 'Microbiology', 'price' => 7000, 'description' => 'Urine culture with antibiotic sensitivity'],
            ['name' => 'High Vaginal Swab (HVS)', 'category' => 'Microbiology', 'price' => 6000, 'description' => 'Vaginal swab culture and sensitivity'],
            ['name' => 'Wound Swab Culture', 'category' => 'Microbiology', 'price' => 6000, 'description' => 'Wound swab microbiology culture'],
            ['name' => 'Stool Analysis', 'category' => 'Microbiology', 'price' => 4000, 'description' => 'Stool microscopy and culture'],

            // Urinalysis
            ['name' => 'Urinalysis (Urine FEME)', 'category' => 'Urinalysis', 'price' => 3000, 'description' => 'Urine full examination'],
            ['name' => 'Urine Pregnancy Test', 'category' => 'Urinalysis', 'price' => 2500, 'description' => 'HCG urine pregnancy test'],

            // Immunology/Serology
            ['name' => 'HIV Screening', 'category' => 'Immunology/Serology', 'price' => 4000, 'description' => 'HIV antibody/antigen screening'],
            ['name' => 'HBsAg (Hepatitis B)', 'category' => 'Immunology/Serology', 'price' => 4500, 'description' => 'Hepatitis B surface antigen'],
            ['name' => 'HCV (Hepatitis C)', 'category' => 'Immunology/Serology', 'price' => 5000, 'description' => 'Hepatitis C antibody'],
            ['name' => 'VDRL (Syphilis)', 'category' => 'Immunology/Serology', 'price' => 3500, 'description' => 'Syphilis serology test'],
            ['name' => 'Rheumatoid Factor (RF)', 'category' => 'Immunology/Serology', 'price' => 4500, 'description' => 'Rheumatoid factor test'],
            ['name' => 'ASO Titer', 'category' => 'Immunology/Serology', 'price' => 4500, 'description' => 'Antistreptolysin O titer'],

            // Hormones/Endocrinology
            ['name' => 'Thyroid Profile (T3, T4, TSH)', 'category' => 'Hormones/Endocrinology', 'price' => 12000, 'description' => 'Complete thyroid function test'],
            ['name' => 'Prolactin', 'category' => 'Hormones/Endocrinology', 'price' => 6000, 'description' => 'Serum prolactin level'],
            ['name' => 'Testosterone', 'category' => 'Hormones/Endocrinology', 'price' => 7000, 'description' => 'Serum testosterone level'],
            ['name' => 'Progesterone', 'category' => 'Hormones/Endocrinology', 'price' => 7000, 'description' => 'Serum progesterone level'],

            // Coagulation
            ['name' => 'Prothrombin Time (PT)', 'category' => 'Coagulation', 'price' => 5000, 'description' => 'Blood clotting time'],
            ['name' => 'Activated Partial Thromboplastin Time (APTT)', 'category' => 'Coagulation', 'price' => 5500, 'description' => 'Clotting factor assay'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($tests as $testData) {
            $category = LabCategory::where('name', $testData['category'])->first();
            if (!$category) {
                $this->command->warn('⚠ Category not found: ' . $testData['category']);
                $skipped++;
                continue;
            }

            $existing = LabTest::where('name', $testData['name'])->where('lab_category_id', $category->id)->first();
            if (!$existing) {
                LabTest::create([
                    'lab_category_id' => $category->id,
                    'name' => $testData['name'],
                    'price' => $testData['price'],
                    'description' => $testData['description'],
                ]);
                $created++;
                $this->command->info('✓ Created: ' . $testData['name']);
            } else {
                $skipped++;
                $this->command->warn('⊘ Skipped (exists): ' . $testData['name']);
            }
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' lab tests');
        $this->command->info('  Skipped: ' . $skipped . ' lab tests (already exist)');
        $this->command->info('  Total: ' . ($created + $skipped) . ' lab tests');
    }
}
