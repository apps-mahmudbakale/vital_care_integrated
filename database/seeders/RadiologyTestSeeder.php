<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RadiologyTest;

class RadiologyTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // First, ensure we have categories
        $categories = $this->ensureCategories();

        $tests = [
            [
                'name' => 'Chest X-Ray',
                'description' => 'Radiographic examination of the chest',
                'price' => 15000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'Abdominal X-Ray',
                'description' => 'Radiographic examination of the abdomen',
                'price' => 18000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'Skull X-Ray',
                'description' => 'Radiographic examination of the skull',
                'price' => 20000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'Pelvis X-Ray',
                'description' => 'Radiographic examination of the pelvis',
                'price' => 17000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'Spine X-Ray (Cervical)',
                'description' => 'Radiographic examination of cervical spine',
                'price' => 22000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'Spine X-Ray (Lumbar)',
                'description' => 'Radiographic examination of lumbar spine',
                'price' => 22000,
                'category' => 'X-Ray',
            ],
            [
                'name' => 'CT Scan - Head',
                'description' => 'Computed tomography of the head',
                'price' => 85000,
                'category' => 'CT Scan',
            ],
            [
                'name' => 'CT Scan - Chest',
                'description' => 'Computed tomography of the chest',
                'price' => 90000,
                'category' => 'CT Scan',
            ],
            [
                'name' => 'CT Scan - Abdomen & Pelvis',
                'description' => 'Computed tomography of abdomen and pelvis',
                'price' => 95000,
                'category' => 'CT Scan',
            ],
            [
                'name' => 'MRI - Brain',
                'description' => 'Magnetic resonance imaging of the brain',
                'price' => 120000,
                'category' => 'MRI',
            ],
            [
                'name' => 'MRI - Spine',
                'description' => 'Magnetic resonance imaging of the spine',
                'price' => 125000,
                'category' => 'MRI',
            ],
            [
                'name' => 'Ultrasound - Abdomen',
                'description' => 'Ultrasound examination of the abdomen',
                'price' => 25000,
                'category' => 'Ultrasound',
            ],
            [
                'name' => 'Ultrasound - Pelvis',
                'description' => 'Ultrasound examination of the pelvis',
                'price' => 25000,
                'category' => 'Ultrasound',
            ],
            [
                'name' => 'Ultrasound - Obstetric',
                'description' => 'Ultrasound examination for pregnancy',
                'price' => 30000,
                'category' => 'Ultrasound',
            ],
            [
                'name' => 'Mammography',
                'description' => 'Breast imaging examination',
                'price' => 35000,
                'category' => 'Mammography',
            ],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($tests as $testData) {
            $existing = RadiologyTest::where('name', $testData['name'])->first();
            
            if (!$existing) {
                $categoryId = $categories[$testData['category']];
                RadiologyTest::create([
                    'name' => $testData['name'],
                    'description' => $testData['description'],
                    'price' => $testData['price'],
                    'radiology_category_id' => $categoryId,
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
        $this->command->info('  Created: ' . $created . ' tests');
        $this->command->info('  Skipped: ' . $skipped . ' tests (already exist)');
        $this->command->info('  Total: ' . ($created + $skipped) . ' tests');
    }

    /**
     * Ensure radiology categories exist with modality codes
     */
    private function ensureCategories(): array
    {
        $categoryData = [
            'X-Ray'       => 'DX',
            'CT Scan'     => 'CT',
            'MRI'         => 'MR',
            'Ultrasound'  => 'US',
            'Mammography' => 'MG',
        ];

        $categories = [];

        foreach ($categoryData as $name => $modality) {
            $category = \App\Models\RadiologyCategory::firstOrCreate(
                ['name' => $name],
                ['modality' => $modality]
            );

            // Update modality if it's missing on existing records
            if (!$category->modality) {
                $category->update(['modality' => $modality]);
            }

            $categories[$name] = $category->id;
        }

        return $categories;
    }
}
