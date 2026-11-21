<?php

namespace App\Console\Commands;

use App\Models\Admission;
use App\Services\Billing\BedChargeService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ChargeDailyBedFees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:charge-daily-bed-fees
                            {--date= : Bill up to this date (Y-m-d) instead of today}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Automatically charge daily bed and nursing fees for admitted patients';

    public function handle(BedChargeService $charges): int
    {
        $through = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : Carbon::today();

        $admissions = Admission::where('status', Admission::STATUS_ADMITTED)
            ->whereNotNull('bed_id')
            ->where('admitted_at', '<=', $through->copy()->endOfDay())
            ->with('bed')
            ->get();

        $this->info('Billing to ' . $through->toDateString() . ' for ' . $admissions->count() . ' active admission(s).');

        $total = 0;

        foreach ($admissions as $admission) {
            $created = $charges->chargeThrough($admission, $through);

            if ($created->isEmpty()) {
                $this->line("Admission #{$admission->id} ({$admission->admission_no}): already billed.");
                continue;
            }

            $total += $created->count();
            $this->info("Admission #{$admission->id} ({$admission->admission_no}): " . $created->count() . ' line(s) billed, ₦'
                . number_format($created->sum('payable_amount'), 2) . ' payable.');
        }

        $this->info("Done. {$total} line(s) created.");

        return self::SUCCESS;
    }
}
