<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Admission;
use App\Models\Billing;
use Carbon\Carbon;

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
        $admissions = Admission::where('status', 'admitted')->with('bed')->get();

        $this->info("Found " . $admissions->count() . " active admissions.");

        foreach ($admissions as $admission) {
            $bed = $admission->bed;
            if (!$bed || !$bed->price) {
                $this->warn("Skipping admission #{$admission->id}: No bed or price defined.");
                continue;
            }

            $billRef = "BED-CHARGE-{$admission->id}-" . $today->format('Ymd');

            // Check if already billed for today
            $alreadyBilled = Billing::where('bill_ref', $billRef)->exists();

            if (!$alreadyBilled) {
                Billing::create([
                    'service'    => 'bed:' . $bed->name,
                    'service_id' => $bed->id,
                    'user_id'    => $admission->patient_id,
                    'quantity'   => 1,
                    'amount'     => $bed->price,
                    'bill_ref'   => $billRef,
                    'payer_id'   => $admission->patient_id,
                    'branch_id'  => $admission->branch_id,
                    'status'     => 0,
                ]);

                $this->info("Charged daily bed fee for Admission #{$admission->id} (Patient ID: {$admission->patient_id})");
            } else {
                $this->line("Admission #{$admission->id} already billed for today.");
            }
        }

        $this->info("Daily bed fee charging completed.");
    }
}
