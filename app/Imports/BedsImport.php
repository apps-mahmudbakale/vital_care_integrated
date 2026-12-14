<?php

namespace App\Imports;

use App\Models\Bed;
use App\Models\Ward;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Expected columns:
 *   name | ward | price | status
 *
 * - ward: ward name (created if not found)
 * - status: available | occupied | maintenance  (defaults to available)
 *
 * Example:
 *   Bed A1 | Male Ward | 3000 | available
 */
class BedsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private int $created = 0;
    private int $updated = 0;
    private int $wardsCreated = 0;
    private array $failures = [];

    private static array $validStatuses = ['available', 'occupied', 'maintenance'];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            $name     = trim((string) ($row['name'] ?? ''));
            $wardName = trim((string) ($row['ward'] ?? ''));

            if ($name === '') {
                $this->failures[] = ['row' => $rowNumber, 'reason' => 'Bed name is required.'];
                continue;
            }

            if ($wardName === '') {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Ward is required for bed '{$name}'."];
                continue;
            }

            $price = $this->normalizePrice($row['price'] ?? 0);

            if ($price === null) {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Invalid price for '{$name}'."];
                continue;
            }

            $status = strtolower(trim((string) ($row['status'] ?? 'available')));
            if (!in_array($status, self::$validStatuses)) {
                $status = 'available';
            }

            $ward = Ward::firstOrCreate(['name' => $wardName], ['nursing_charge' => 0]);
            if ($ward->wasRecentlyCreated) {
                $this->wardsCreated++;
            }

            $bed = Bed::updateOrCreate(
                ['name' => $name, 'ward_id' => $ward->id],
                ['price' => $price, 'status' => $status]
            );

            $bed->wasRecentlyCreated ? $this->created++ : $this->updated++;
        }
    }

    private function normalizePrice(mixed $value): ?float
    {
        if ($value === null || $value === '') return 0.0;
        if (is_numeric($value)) return (float) $value;
        $cleaned = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    public function getCreated(): int      { return $this->created; }
    public function getUpdated(): int      { return $this->updated; }
    public function getWardsCreated(): int { return $this->wardsCreated; }
    public function getFailures(): array   { return $this->failures; }
}
