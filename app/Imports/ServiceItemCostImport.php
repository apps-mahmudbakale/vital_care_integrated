<?php

namespace App\Imports;

use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ServiceItemCostImport implements ToCollection, WithHeadingRow
{
    private int $imported = 0;
    private array $failures = [];

    public function __construct(private int $planId) {}

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNum = $index + 2; // +2 because row 1 is heading

            // Primary match: by ID column
            $serviceItem = null;

            if (!empty($row['id'])) {
                $serviceItem = ServiceItem::find((int) $row['id']);
            }

            // Fallback: match by name + category
            if (!$serviceItem && !empty($row['service_name']) && !empty($row['category'])) {
                $serviceItem = ServiceItem::where('description', $row['service_name'])
                    ->where('category', $row['category'])
                    ->first();
            }

            if (!$serviceItem) {
                $this->failures[] = [
                    'row'    => $rowNum,
                    'reason' => "Service not found (ID: " . ($row['id'] ?? 'n/a') . ", Name: " . ($row['service_name'] ?? 'n/a') . ")",
                ];
                continue;
            }

            $capitated = in_array(
                strtoupper(trim((string) ($row['capitated'] ?? ''))),
                ['TRUE', '1', 'YES']
            );

            ServiceItemCost::updateOrCreate(
                ['service_item_id' => $serviceItem->id, 'plan_id' => $this->planId],
                [
                    'price'       => is_numeric($row['price'] ?? null)       ? (float) $row['price']       : 0,
                    'follow_up'   => is_numeric($row['follow_up'] ?? null)   ? (float) $row['follow_up']   : 0,
                    'theatre'     => is_numeric($row['theatre'] ?? null)     ? (float) $row['theatre']     : 0,
                    'anaesthesia' => is_numeric($row['anaesthesia'] ?? null) ? (float) $row['anaesthesia'] : 0,
                    'surgeon'     => is_numeric($row['surgeon'] ?? null)     ? (float) $row['surgeon']     : 0,
                    'other'       => is_numeric($row['other'] ?? null)       ? (float) $row['other']       : 0,
                    'co_pay'      => is_numeric($row['co_pay'] ?? null)      ? (int)   $row['co_pay']      : 100,
                    'capitated'   => $capitated,
                ]
            );

            $this->imported++;
        }
    }

    public function getImported(): int
    {
        return $this->imported;
    }

    public function getFailures(): array
    {
        return $this->failures;
    }
}
