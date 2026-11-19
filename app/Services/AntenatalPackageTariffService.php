<?php

namespace App\Services;

use App\Models\AntenatalPackage;
use App\Models\AntenatalPackageItem;
use App\Models\Drug;
use App\Models\DrugGeneric;
use App\Models\LabTest;
use App\Models\Procedure;
use App\Models\RadiologyTest;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Models\Specialty;
use App\Services\Billing\BillingService;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps antenatal packages and their covered services visible to the plan /
 * coverage machinery as ordinary ServiceItems with a self-pay tariff.
 */
class AntenatalPackageTariffService
{
    public function __construct(private BillingService $billing) {}

    public function syncPackage(AntenatalPackage $package): ServiceItem
    {
        $item = ServiceItem::updateOrCreate(
            [
                'serviceable_type' => $package->getMorphClass(),
                'serviceable_id' => $package->id,
            ],
            [
                'description' => $package->name,
                'category' => 'antenatal',
            ]
        );

        $plan = $this->billing->defaultPlan();

        if ($plan) {
            ServiceItemCost::updateOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $plan->id],
                [
                    'price' => $package->price,
                    'co_pay' => 100,
                    'is_covered' => true,
                ]
            );
        }

        return $item;
    }

    public function syncAll(AntenatalPackage $package): void
    {
        $this->syncPackage($package);

        foreach ($package->items()->with('itemable')->get() as $item) {
            $this->syncItem($item);
        }
    }

    public function syncItem(AntenatalPackageItem $item): bool
    {
        $serviceable = $item->itemable;

        if (!$serviceable) {
            return false;
        }

        $serviceItem = ServiceItem::updateOrCreate(
            [
                'serviceable_type' => $serviceable->getMorphClass(),
                'serviceable_id' => $serviceable->id,
            ],
            [
                'description' => $serviceable->name ?? $serviceable->description ?? 'Service',
                'category' => $this->categoryFor($serviceable),
            ]
        );

        $plan = $this->billing->defaultPlan();

        if ($plan) {
            ServiceItemCost::firstOrCreate(
                ['service_item_id' => $serviceItem->id, 'plan_id' => $plan->id],
                [
                    'price' => $serviceable->price ?? 0,
                    'co_pay' => 100,
                    'is_covered' => true,
                ]
            );
        }

        return true;
    }

    /** @return array{synced: bool, label: string, detail: string} */
    public function packageStatus(AntenatalPackage $package): array
    {
        $item = ServiceItem::where('serviceable_type', $package->getMorphClass())
            ->where('serviceable_id', $package->id)
            ->first();
        $plan = $this->billing->defaultPlan();
        $cost = $item && $plan
            ? ServiceItemCost::where('service_item_id', $item->id)->where('plan_id', $plan->id)->first()
            : null;

        $priceMatches = $cost && (float) $cost->price === (float) $package->price;
        $synced = (bool) ($item && $cost && $priceMatches && $cost->is_covered);

        return [
            'synced' => $synced,
            'label' => $synced ? 'Tariff synced' : 'Tariff needs sync',
            'detail' => !$item
                ? 'No ServiceItem for this package.'
                : (!$cost
                    ? 'No cash-plan tariff for this package.'
                    : (!$priceMatches
                        ? 'Tariff price differs from the package price.'
                        : 'Cash-plan tariff matches the package price.')),
        ];
    }

    /** @return array{synced: bool, label: string, detail: string} */
    public function itemStatus(AntenatalPackageItem $item): array
    {
        $serviceable = $item->itemable;

        if (!$serviceable) {
            return [
                'synced' => false,
                'label' => 'Service missing',
                'detail' => 'The underlying service record no longer exists.',
            ];
        }

        $serviceItem = ServiceItem::where('serviceable_type', $serviceable->getMorphClass())
            ->where('serviceable_id', $serviceable->id)
            ->first();
        $plan = $this->billing->defaultPlan();
        $cost = $serviceItem && $plan
            ? ServiceItemCost::where('service_item_id', $serviceItem->id)->where('plan_id', $plan->id)->first()
            : null;
        $synced = (bool) ($serviceItem && $cost);

        return [
            'synced' => $synced,
            'label' => $synced ? 'Tariff synced' : 'Tariff needs sync',
            'detail' => !$serviceItem
                ? 'No ServiceItem for this service.'
                : 'No cash-plan tariff for this service.',
        ];
    }

    private function categoryFor(Model $serviceable): string
    {
        return match (true) {
            $serviceable instanceof LabTest => 'lab',
            $serviceable instanceof RadiologyTest => 'radiology',
            $serviceable instanceof Procedure => 'procedures',
            $serviceable instanceof Drug, $serviceable instanceof DrugGeneric => 'pharmacy',
            $serviceable instanceof Specialty => 'consultation',
            default => 'consumables',
        };
    }
}
