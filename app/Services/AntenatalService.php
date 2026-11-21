<?php

namespace App\Services;

use App\Contracts\CoverageService;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackageItem;
use App\Models\AntenatalPackageUsage;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Models\Specialty;
use App\Services\Billing\BillingService;

class AntenatalService implements CoverageService
{
    /**
     * Decide whether a service is covered by the patient's active antenatal package.
     *
     * Coverage is blocked while the package charge is unpaid and when a finite
     * item limit has been consumed. Usage comes from the ledger, never bills.
     *
     * @return array<string, mixed>|null Null when there is no applicable cover.
     */
    public function checkCoverage(int $patientId, string $serviceCategory, int $serviceId): ?array
    {
        $enrollment = AntenatalEnrollment::where('patient_id', $patientId)
            ->where('is_active', true)
            ->latest()
            ->first();

        if (!$enrollment) {
            return null;
        }

        if (!$this->packageIsPaid($enrollment)) {
            return [
                'covered' => false,
                'reason' => 'unpaid_package',
                'message' => 'Antenatal package has not been paid for.',
            ];
        }

        $packageItem = $this->findPackageItem($enrollment, $serviceCategory, $serviceId);

        if (!$packageItem) {
            return null;
        }

        $context = [
            'package_name' => $enrollment->package?->name,
            'package_item_id' => $packageItem->id,
        ];

        if (is_null($packageItem->limit)) {
            return $context + [
                'covered' => true,
                'usage' => 'unlimited',
            ];
        }

        $used = $this->usedCount($enrollment, $packageItem);

        if ($used >= (int) $packageItem->limit) {
            return $context + [
                'covered' => false,
                'reason' => 'limit_exceeded',
                'limit' => (int) $packageItem->limit,
                'usage' => $used,
            ];
        }

        return $context + [
            'covered' => true,
            'usage' => $used,
            'limit' => (int) $packageItem->limit,
        ];
    }

    /**
     * Only the package charge counts; other charges sharing the bill reference
     * (visit investigations, for example) must not change the payment state.
     */
    public function packageIsPaid(AntenatalEnrollment $enrollment): bool
    {
        if (!$enrollment->bill_ref) {
            return true;
        }

        if (app(BillingService::class)->billingMode() === 'post_paid') {
            return true;
        }

        $charges = Billing::where('bill_ref', $enrollment->bill_ref)
            ->where(function ($query) {
                $query->whereRaw('LOWER(service) LIKE ?', ['antenatal:%'])
                    ->orWhereRaw('LOWER(service) LIKE ?', ['antenatal package:%']);
            })
            ->get();

        if ($charges->isEmpty()) {
            return false;
        }

        return $charges->every(fn (Billing $charge) => $charge->isSettled());
    }

    public function usedCount(AntenatalEnrollment $enrollment, AntenatalPackageItem $item): int
    {
        return (int) AntenatalPackageUsage::where('antenatal_enrollment_id', $enrollment->id)
            ->where('antenatal_package_item_id', $item->id)
            ->sum('quantity');
    }

    /**
     * Record one covered use. Called once the zero-payable charge is committed.
     */
    public function recordUsage(
        AntenatalEnrollment $enrollment,
        AntenatalPackageItem $item,
        string $serviceType,
        int $serviceId,
        int $quantity = 1,
        ?AntenatalVisit $visit = null,
        ?Billing $billing = null
    ): AntenatalPackageUsage {
        return AntenatalPackageUsage::create([
            'antenatal_enrollment_id' => $enrollment->id,
            'antenatal_package_item_id' => $item->id,
            'patient_id' => $enrollment->patient_id,
            'antenatal_visit_id' => $visit?->id,
            'billing_id' => $billing?->id,
            'service_type' => $serviceType,
            'service_id' => $serviceId,
            'quantity' => max(1, $quantity),
        ]);
    }

    private function findPackageItem(
        AntenatalEnrollment $enrollment,
        string $serviceCategory,
        int $serviceId
    ): ?AntenatalPackageItem {
        foreach ($this->modelClassesFor($serviceCategory) as $modelClass) {
            $item = AntenatalPackageItem::where('antenatal_package_id', $enrollment->antenatal_package_id)
                ->where('itemable_type', $modelClass)
                ->where('itemable_id', $serviceId)
                ->first();

            if ($item) {
                return $item;
            }
        }

        return null;
    }

    /** @return array<int, class-string> */
    private function modelClassesFor(string $category): array
    {
        return match ($category) {
            'laboratory' => [LabTest::class],
            'radiology' => [RadiologyTest::class],
            'procedures' => [Procedure::class],
            'consultation', 'consultations' => [Specialty::class, Procedure::class],
            'pharmacy' => [Drug::class, DrugGeneric::class],
            default => [],
        };
    }
}
