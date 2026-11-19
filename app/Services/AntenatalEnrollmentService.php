<?php

namespace App\Services;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\Billing;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Support\Facades\DB;

/**
 * Creates and maintains antenatal episodes.
 *
 * The package is a catalog service like any other: its tariff lives in
 * ServiceItemCost and the enrolment charge goes through BillingService.
 */
class AntenatalEnrollmentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $creator = null): AntenatalEnrollment
    {
        $package = AntenatalPackage::findOrFail($data['antenatal_package_id']);
        $patient = Patient::findOrFail($data['patient_id']);

        return DB::transaction(function () use ($data, $package, $patient, $creator) {
            AntenatalEnrollment::where('patient_id', $patient->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $reference = AntenatalEnrollment::generateEnrollmentNo();

            $enrollment = AntenatalEnrollment::create([
                'patient_id' => $patient->id,
                // Transition column: must hold a real users.id until billing
                // moves to patient_id.
                'user_id' => $creator?->id ?? auth()->id() ?? $patient->user_id,
                'created_by_id' => $creator?->id ?? auth()->id(),
                'enrollment_no' => $reference,
                'bill_ref' => $reference,
                'antenatal_package_id' => $package->id,
                'lmp' => $data['lmp'] ?? null,
                'gravida' => $data['gravida'] ?? null,
                'parity' => $data['parity'] ?? null,
                'current_pregnancy' => $data['current_pregnancy'] ?? null,
                'alive' => $data['alive'] ?? null,
                'miscarriage' => $data['miscarriage'] ?? null,
                'indication' => $data['indication'] ?? null,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'is_active' => true,
                'branch_id' => $data['branch_id'] ?? $patient->branch_id ?? session('active_branch_id'),
            ]);

            $this->chargePackage($enrollment, $package);

            return $enrollment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AntenatalEnrollment $enrollment, array $data): AntenatalEnrollment
    {
        $fields = [
            'lmp', 'gravida', 'parity', 'current_pregnancy', 'alive',
            'miscarriage', 'indication', 'start_date', 'is_active',
        ];

        $update = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $update[$field] = $data[$field];
            }
        }

        if (isset($data['patient_id'])) {
            $update['patient_id'] = $data['patient_id'];
        }

        $packageChanged = isset($data['antenatal_package_id'])
            && (int) $data['antenatal_package_id'] !== (int) $enrollment->antenatal_package_id;

        if ($packageChanged) {
            $update['antenatal_package_id'] = $data['antenatal_package_id'];
        }

        DB::transaction(function () use ($enrollment, $update, $packageChanged, $data) {
            $enrollment->update($update);

            if ($packageChanged) {
                // A different package is a new charge, with its own settlement ref.
                $reference = AntenatalEnrollment::generateEnrollmentNo();
                $enrollment->update(['bill_ref' => $reference]);
                $this->chargePackage(
                    $enrollment,
                    AntenatalPackage::findOrFail($data['antenatal_package_id'])
                );
            }
        });

        return $enrollment->refresh();
    }

    /**
     * Package contents with usage read from the antenatal usage ledger.
     *
     * @return array<int, array<string, mixed>>
     */
    public function usageData(AntenatalEnrollment $enrollment): array
    {
        if (!$enrollment->package) {
            return [];
        }

        $coverage = app(AntenatalService::class);
        $usage = [];

        foreach ($enrollment->package->items as $item) {
            $used = $coverage->usedCount($enrollment, $item);

            $usage[] = [
                'name' => $item->itemable->name ?? 'Unknown service',
                'type' => $this->categoryFor($item->itemable_type),
                'limit' => $item->limit,
                'used' => $used,
                'remaining' => is_null($item->limit) ? 'Unlimited' : max(0, (int) $item->limit - $used),
            ];
        }

        return $usage;
    }

    private function categoryFor(?string $modelClass): string
    {
        return match ($modelClass) {
            \App\Models\LabTest::class => 'laboratory',
            \App\Models\RadiologyTest::class => 'radiology',
            \App\Models\Procedure::class => 'procedures',
            \App\Models\Drug::class, \App\Models\DrugGeneric::class => 'pharmacy',
            default => 'other',
        };
    }

    private function chargePackage(AntenatalEnrollment $enrollment, AntenatalPackage $package): Billing
    {
        $item = $this->syncPackageTariff($package);
        $patient = Patient::findOrFail($enrollment->patient_id);

        return app(BillingService::class)->createCharge(
            $item,
            'antenatal',
            $enrollment->bill_ref,
            $patient,
            1,
            [
                'label' => $package->name,
                'branch_id' => $enrollment->branch_id ?? session('active_branch_id'),
            ]
        );
    }

    /** Keep the package's self-pay tariff aligned with its configured price. */
    private function syncPackageTariff(AntenatalPackage $package): ServiceItem
    {
        return app(AntenatalPackageTariffService::class)->syncPackage($package);
    }
}
