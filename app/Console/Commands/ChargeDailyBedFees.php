<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Admission;
use App\Models\Billing;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChargeDailyBedFees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:charge-daily-bed-fees';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Automatically charge daily bed fees for admitted patients';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        
        // Get all admissions grouped by branch
        $admissions = Admission::where('status', 'admitted')
            ->with(['bed', 'branch'])
            ->get();

        $this->info("Found " . $admissions->count() . " active admissions.");

        $billedCount = 0;
        $skippedCount = 0;

        foreach ($admissions as $admission) {
            try {
                $bed = $admission->bed;
                if (!$bed || !$bed->price) {
                    $this->warn("Skipping admission #{$admission->id}: No bed or price defined.");
                    $skippedCount++;
                    continue;
                }

                $billRef = "BED-CHARGE-{$admission->id}-" . $today->format('Ymd');

                // Check if already billed for today (using withoutGlobalScope to bypass branch scope)
                $alreadyBilled = Billing::withoutGlobalScope('branch')
                    ->where('bill_ref', $billRef)
                    ->exists();

                if (!$alreadyBilled) {
                    DB::transaction(function () use ($admission, $bed, $billRef) {
                        Billing::create([
                            'service'    => 'Bed Fee: ' . $bed->name,
                            'service_id' => $bed->id,
                            'user_id'    => $admission->patient_id,
                            'quantity'   => 1,
                            'amount'     => $bed->price,
                            'bill_ref'   => $billRef,
                            'payer_id'   => $admission->patient_id,
                            'status'     => 0, // Unpaid
                            'branch_id'  => $admission->branch_id, // Explicitly set branch_id
                        ]);
                    });

                    $this->info("Charged daily bed fee for Admission #{$admission->id} (Patient ID: {$admission->patient_id})");
                    $billedCount++;
                } else {
                    $this->line("Admission #{$admission->id} already billed for today.");
                }
            } catch (\Exception $e) {
                $this->error("Error billing admission #{$admission->id}: {$e->getMessage()}");
                $skippedCount++;
            }
        }

        $this->info("Daily bed fee charging completed. Billed: {$billedCount}, Skipped: {$skippedCount}");
    }
}
