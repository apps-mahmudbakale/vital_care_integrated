<?php

namespace Database\Seeders;

use App\Models\HmoPlan;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Database\Seeder;

class ServiceItemCostSeeder extends Seeder
{
    /**
     * Seed default self-pay pricing for all ServiceItem records.
     */
    public function run(): void
    {
        // Resolve or create the self-pay plan
        $selfPay = HmoPlan::where('is_insurance', false)->orderBy('id')->first();

        if (! $selfPay) {
            $selfPay = HmoPlan::create([
                'name'         => 'Self Pay',
                'is_insurance' => false,
            ]);
        }

        // Chunk through all ServiceItem records and create costs where missing
        ServiceItem::query()->chunk(100, function ($items) use ($selfPay) {
            $items->load('serviceable');

            foreach ($items as $item) {
                $price = $item->serviceable?->price ?? 0;

                ServiceItemCost::firstOrCreate(
                    [
                        'service_item_id' => $item->id,
                        'plan_id'         => $selfPay->id,
                    ],
                    [
                        'price'     => $price,
                        'co_pay'    => 100,
                        'capitated' => false,
                    ]
                );
            }
        });
    }
}
