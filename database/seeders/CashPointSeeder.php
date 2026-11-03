<?php

namespace Database\Seeders;

use App\Models\CashPoint;
use Illuminate\Database\Seeder;

class CashPointSeeder extends Seeder
{
    /**
     * Seed the default cash points used by payment/receipt flows.
     *
     * Safe to re-run: existing cash points are left untouched.
     */
    public function run(): void
    {
        $points = [
            ['name' => 'OPD Cashier',      'location' => 'Account Department'],
            ['name' => 'Pharmacy Cashier', 'location' => 'Pharmacy'],
            ['name' => 'Optical Cashier',  'location' => 'Optical Clinic'],
            ['name' => 'Admission Cashier','location' => 'Admission'],
            ['name' => 'VIP Cashier',      'location' => 'VIP Lounge'],
        ];

        $created = 0;
        $skipped = 0;

        foreach ($points as $point) {
            $cashPoint = CashPoint::firstOrCreate(
                ['name' => $point['name']],
                ['location' => $point['location']]
            );

            $cashPoint->wasRecentlyCreated ? $created++ : $skipped++;
        }

        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' cash points');
        $this->command->info('  Skipped: ' . $skipped . ' cash points (already exist)');
    }
}
