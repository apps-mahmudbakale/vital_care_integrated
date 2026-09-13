<?php

namespace App\Console\Commands;

use App\Models\Admission;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BillAdmissionBedFees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:bill-admission-bed-fees';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically bill active admissions for bed fees at midnight';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $this->info('Starting bed fee billing process...');

            // Get all active admissions (not discharged)
            $activeAdmissions = Admission::whereNull('discharged_at')
                ->with(['patient', 'bed.ward'])
                ->get();

            $billedCount = 0;
            $failedCount = 0;

            foreach ($activeAdmissions as $admission) {
                try {
                    // Get bed fee from the bed's ward
                    $bedFee = $admission->bed?->ward?->bed_fee ?? 0;

                    if ($bedFee <= 0) {
                        $this->warn("Admission {$admission->id}: No bed fee configured for ward");
                        continue;
                    }

                    // Check if already billed today
                    $alreadyBilled = Invoice::where('admission_id', $admission->id)
                        ->whereDate('created_at', today())
                        ->where('description', 'like', '%Bed Fee%')
                        ->exists();

                    if ($alreadyBilled) {
                        $this->info("Admission {$admission->id}: Already billed today");
                        continue;
                    }

                    // Create invoice for bed fee
                    DB::transaction(function () use ($admission, $bedFee, &$billedCount) {
                        $invoice = Invoice::create([
                            'admission_id' => $admission->id,
                            'patient_id' => $admission->patient_id,
                            'description' => 'Bed Fee - ' . now()->format('d M Y'),
                            'amount' => $bedFee,
                            'status' => 'pending',
                            'invoice_date' => now(),
                            'due_date' => now()->addDays(7),
                        ]);

                        // Create invoice item
                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'description' => 'Daily Bed Fee',
                            'quantity' => 1,
                            'unit_price' => $bedFee,
                            'amount' => $bedFee,
                        ]);

                        $billedCount++;
                    });

                    $this->info("Admission {$admission->id}: Bed fee of {$bedFee} billed successfully");
                } catch (\Exception $e) {
                    $failedCount++;
                    $this->error("Admission {$admission->id}: Failed to bill - {$e->getMessage()}");
                    Log::error("Bed fee billing failed for admission {$admission->id}: {$e->getMessage()}");
                }
            }

            $this->info("Bed fee billing completed: {$billedCount} billed, {$failedCount} failed");
            Log::info("Bed fee billing completed: {$billedCount} billed, {$failedCount} failed");
        } catch (\Exception $e) {
            $this->error("Bed fee billing process failed: {$e->getMessage()}");
            Log::error("Bed fee billing process failed: {$e->getMessage()}");
        }
    }
}
