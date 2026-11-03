<?php

namespace Database\Seeders;

use App\Models\DrugBatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DrugBatchSeeder extends Seeder
{
    /**
     * Create a batch for every drug product (and a default store if none exist),
     * so pharmacy dispensing always has a batch to select.
     *
     * Safe to re-run: drugs that already have batches are left untouched.
     */
    public function run(): void
    {
        // Resolve the main branch (used by branch-scoped store/batch columns)
        $branchId = DB::table('branches')->where('code', 'MAIN')->value('id')
            ?? DB::table('branches')->value('id');

        // Ensure a pharmacy store exists to own the batches
        $store = DB::table('pharmacy_stores')->orderBy('id')->first();
        if ($store) {
            $storeId = $store->id;
        } else {
            $storeId = DB::table('pharmacy_stores')->insertGetId([
                'name'       => 'Main Pharmacy Store',
                'location'   => 'Main Branch',
                'branch_id'  => $branchId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->command->info('✓ Created default pharmacy store');
        }

        $created = 0;
        $skipped = 0;

        $drugs = DB::table('drugs')->select('id', 'name', 'stock_quantity')->orderBy('id')->get();

        foreach ($drugs as $drug) {
            // Leave drugs that already have batches (e.g. created via the UI) alone
            if (DrugBatch::where('drug_id', $drug->id)->exists()) {
                $skipped++;
                continue;
            }

            $total = max(0, (int) $drug->stock_quantity);

            // Split stock across two batches (60/40) so batch quantities add up
            // exactly to the drug's stock quantity shown in the UI.
            if ($total > 1) {
                $first = (int) round($total * 0.6);
                $quantities = [$first, $total - $first];
            } else {
                $quantities = [$total];
            }

            $expiries = [now()->addMonths(12), now()->addMonths(18)];

            foreach ($quantities as $i => $qty) {
                DrugBatch::firstOrCreate(
                    [
                        'drug_id'      => $drug->id,
                        'batch_number' => sprintf('BATCH-%03d-%d', $drug->id, $i + 1),
                    ],
                    [
                        'store_id'    => $storeId,
                        'branch_id'   => $branchId,
                        'quantity'    => $qty,
                        'expiry_date' => $expiries[$i],
                    ]
                );
                $created++;
            }

            $this->command->info('✓ Batches: ' . $drug->name);
        }

        $this->command->info('');
        $this->command->info('Summary:');
        $this->command->info('  Created: ' . $created . ' batches');
        $this->command->info('  Skipped: ' . $skipped . ' drugs (already have batches)');
    }
}
