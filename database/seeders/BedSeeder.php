<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\Ward;
use Illuminate\Database\Seeder;

class BedSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bedConfig = [
            'General Ward' => ['count' => 12, 'price' => 5000],
            'Maternity Ward' => ['count' => 10, 'price' => 7000],
            'Pediatric Ward' => ['count' => 8, 'price' => 6000],
            'Surgical Ward' => ['count' => 10, 'price' => 6000],
            'Intensive Care Unit (ICU)' => ['count' => 6, 'price' => 25000],
            'Private Ward' => ['count' => 6, 'price' => 15000],
            'Isolation Ward' => ['count' => 4, 'price' => 10000],
            'High Dependency Unit (HDU)' => ['count' => 4, 'price' => 18000],
        ];

        $created = 0;

        foreach ($bedConfig as $wardName => $config) {
            $ward = Ward::where('name', $wardName)->first();
            if (!$ward) {
                $this->command->warn('⚠ Ward not found: ' . $wardName);
                continue;
            }

            for ($i = 1; $i <= $config['count']; $i++) {
                $bedName = $wardName === 'General Ward' ? 'G-' . str_pad($i, 2, '0') :
                    (str_replace(' ', '', $wardName) . '-' . str_pad($i, 2, '0'));

                $existing = Bed::where('ward_id', $ward->id)->where('name', $bedName)->first();
                if (!$existing) {
                    Bed::create([
                        'ward_id' => $ward->id,
                        'name' => $bedName,
                        'price' => $config['price'],
                        'status' => 'available',
                    ]);
                    $created++;
                }
            }
        }

        $this->command->info('✓ Beds seeded (' . $created . ')');
    }
}
