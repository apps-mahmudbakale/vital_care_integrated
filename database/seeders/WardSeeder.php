<?php

namespace Database\Seeders;

use App\Models\Ward;
use Illuminate\Database\Seeder;

class WardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wards = [
            ['name' => 'General Ward', 'location' => 'Ground Floor', 'description' => 'General medical ward for adult patients'],
            ['name' => 'Maternity Ward', 'location' => 'First Floor', 'description' => 'Maternity and postnatal care ward'],
            ['name' => 'Pediatric Ward', 'location' => 'Second Floor', 'description' => 'Children and infants ward'],
            ['name' => 'Surgical Ward', 'location' => 'First Floor', 'description' => 'Pre- and post-operative surgical ward'],
            ['name' => 'Intensive Care Unit (ICU)', 'location' => 'Ground Floor', 'description' => 'Critical care and intensive monitoring'],
            ['name' => 'Private Ward', 'location' => 'Second Floor', 'description' => 'Private rooms for paying patients'],
            ['name' => 'Isolation Ward', 'location' => 'Ground Floor', 'description' => 'Infectious disease isolation ward'],
            ['name' => 'High Dependency Unit (HDU)', 'location' => 'Ground Floor', 'description' => 'Step-down care from ICU'],
        ];

        foreach ($wards as $ward) {
            Ward::firstOrCreate(['name' => $ward['name']], $ward);
        }

        $this->command->info('✓ Wards seeded (' . count($wards) . ')');
    }
}
