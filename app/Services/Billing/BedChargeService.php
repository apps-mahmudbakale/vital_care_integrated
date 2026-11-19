<?php

namespace App\Services\Billing;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Billing;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Daily inpatient accrual: one bed line and one nursing line per night.
 * Each line is keyed by a deterministic bill_ref, so re-running is safe.
 */
class BedChargeService
{
    public function __construct(private BillingService $billing)
    {
    }

    /**
     * Bill every unbilled night for the admission up to $through (inclusive).
     *
     * @return Collection<int, Billing> newly created lines
     */
    public function chargeThrough(Admission $admission, ?CarbonInterface $through = null): Collection
    {
        $through = ($through ?? now())->copy()->startOfDay();
        $created = collect();

        $day = $admission->admitted_at->copy()->startOfDay();

        if ($admission->bed_charged_through) {
            $resume = $admission->bed_charged_through->copy()->addDay()->startOfDay();

            if ($resume->gt($day)) {
                $day = $resume;
            }
        }

        if ($day->gt($through)) {
            return $created;
        }

        $bed = $admission->bed;

        if (!$bed) {
            return $created;
        }

        while ($day->lte($through)) {
            $this->chargeLine($admission, $bed, 'bed', 'BED-CHARGE-', $day, [], $created);
            $this->chargeLine($admission, $bed, 'nursing', 'NURSING-', $day, ['nursing' => true], $created);
            $day->addDay();
        }

        $admission->forceFill(['bed_charged_through' => $through->toDateString()])->saveQuietly();

        return $created;
    }

    protected function chargeLine(
        Admission $admission,
        Bed $bed,
        string $category,
        string $prefix,
        CarbonInterface $day,
        array $options,
        Collection &$created
    ): void {
        $ref = $prefix . $admission->id . '-' . $day->format('Ymd');

        if (Billing::where('bill_ref', $ref)->exists()) {
            return;
        }

        // A plan that leaves the nursing component unset gets no nursing line.
        if (($options['nursing'] ?? false) && $this->billing->nursingFeeFor($bed, $admission->patient) <= 0) {
            return;
        }

        $created->push($this->billing->createCharge($bed, $category, $ref, $admission->patient, 1, array_merge([
            'branch_id' => $admission->branch_id,
            'admission_id' => $admission->id,
        ], $options)));
    }
}
