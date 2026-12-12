<?php

namespace App\Console\Commands;

use App\Models\HmoPlan;
use App\Models\ServiceItemCost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedPlanCoverage extends Command
{
    protected $signature = 'billing:seed-plan-coverage
                            {plan_id : The HMO plan to seed (use "all" to seed every insurance plan)}
                            {--source=1 : Source plan_id to copy prices from (default: plan 1 / Self Pay)}
                            {--co-pay=10 : Default patient co-pay % for newly created rows (0–100)}
                            {--dry-run : Preview changes without writing to the database}';

    protected $description = 'Copy missing service item costs from a source plan into one or all insurance plans';

    public function handle(): int
    {
        $coPay = (int) $this->option('co-pay');
        if ($coPay < 0 || $coPay > 100) {
            $this->error('--co-pay must be between 0 and 100.');
            return 1;
        }

        $sourcePlanId = (int) $this->option('source');
        $source = HmoPlan::find($sourcePlanId);
        if (!$source) {
            $this->error("Source plan {$sourcePlanId} not found.");
            return 1;
        }

        $planArg = $this->argument('plan_id');
        $targets = $planArg === 'all'
            ? HmoPlan::where('is_insurance', true)->get()
            : HmoPlan::where('id', (int) $planArg)->get();

        if ($targets->isEmpty()) {
            $this->error('No matching insurance plan(s) found.');
            return 1;
        }

        $sourceCosts = ServiceItemCost::where('plan_id', $source->id)
            ->where('is_covered', true)
            ->get();

        if ($sourceCosts->isEmpty()) {
            $this->warn("Source plan \"{$source->name}\" has no covered service item costs.");
            return 0;
        }

        $dry = $this->option('dry-run');

        foreach ($targets as $plan) {
            if ($plan->id === $source->id) {
                $this->line("  Skipping source plan \"{$plan->name}\".");
                continue;
            }

            $existing = ServiceItemCost::where('plan_id', $plan->id)
                ->pluck('service_item_id')
                ->flip();

            $missing = $sourceCosts->filter(fn ($c) => !$existing->has($c->service_item_id));
            $count   = $missing->count();

            if ($count === 0) {
                $this->line("  <info>{$plan->name}</info>: already up to date ({$sourceCosts->count()} services).");
                continue;
            }

            $this->line("  <info>{$plan->name}</info>: {$count} service(s) to add (co-pay {$coPay}%).");

            if ($dry) {
                $missing->each(fn ($c) => $this->line(
                    "    [dry] item_id={$c->service_item_id} price={$c->price}"
                ));
                continue;
            }

            DB::transaction(function () use ($missing, $plan, $coPay) {
                $missing->each(function ($cost) use ($plan, $coPay) {
                    ServiceItemCost::create([
                        'service_item_id' => $cost->service_item_id,
                        'plan_id'         => $plan->id,
                        'price'           => $cost->price,
                        'follow_up'       => $cost->follow_up,
                        'theatre'         => $cost->theatre,
                        'anaesthesia'     => $cost->anaesthesia,
                        'surgeon'         => $cost->surgeon,
                        'other'           => $cost->other,
                        'co_pay'          => $coPay,
                        'capitated'       => false,
                        'is_covered'      => true,
                    ]);
                });
            });

            $this->info("  ✓ {$plan->name}: {$count} service(s) seeded.");
        }

        return 0;
    }
}
