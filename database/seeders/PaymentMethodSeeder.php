<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Seed payment methods offered on payment forms.
     *
     * Wallet and Credit are deliberately NOT seeded here — those are
     * rendered as built-in options by the billing payment form and are
     * settled against the patient's wallet.
     *
     * Safe to re-run: existing payment methods are left untouched.
     */
    public function run(): void
    {
        $methods = [
            'Cash',
            'Card (POS)',
            'Bank Transfer',
            'Mobile Money',
            'Cheque',
        ];

        $created = 0;
        $skipped = 0;

        foreach ($methods as $name) {
            $method = PaymentMethod::firstOrCreate(['name' => $name]);

            $method->wasRecentlyCreated ? $created++ : $skipped++;
        }

        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' payment methods');
        $this->command->info('  Skipped: ' . $skipped . ' payment methods (already exist)');
    }
}
