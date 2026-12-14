<?php

namespace App\Imports;

use App\Models\RadiologyCategory;
use App\Models\RadiologyTest;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Expected columns (case-insensitive, spaces become underscores):
 *   name | category | price | description
 *
 * Example template row:
 *   Chest X-Ray | General | 5000 | PA view
 */
class RadiologyTestsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private int $created = 0;
    private int $updated = 0;
    private int $categoriesCreated = 0;
    private array $failures = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $name     = trim((string) ($row['name'] ?? ''));
            $catName  = trim((string) ($row['category'] ?? ''));
            $price    = $this->normalizePrice($row['price'] ?? $row['default_price'] ?? 0);
            $desc     = trim((string) ($row['description'] ?? '')) ?: null;

            if ($name === '') {
                $this->failures[] = ['row' => $rowNumber, 'reason' => 'Test name is required.'];
                continue;
            }

            if ($catName === '') {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Category is required for '{$name}'."];
                continue;
            }

            if ($price === null) {
                $this->failures[] = ['row' => $rowNumber, 'reason' => "Invalid price for '{$name}'."];
                continue;
            }

            $category = RadiologyCategory::firstOrCreate(['name' => $catName]);
            if ($category->wasRecentlyCreated) {
                $this->categoriesCreated++;
            }

            $test = RadiologyTest::updateOrCreate(
                ['name' => $name, 'radiology_category_id' => $category->id],
                ['price' => $price, 'description' => $desc]
            );

            $test->wasRecentlyCreated ? $this->created++ : $this->updated++;
        }
    }

    private function normalizePrice(mixed $value): ?float
    {
        if ($value === null || $value === '') return 0.0;
        if (is_numeric($value)) return (float) $value;
        $cleaned = preg_replace('/[^0-9.\-]/', '', (string) $value);
        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    public function getCreated(): int             { return $this->created; }
    public function getUpdated(): int             { return $this->updated; }
    public function getCategoriesCreated(): int   { return $this->categoriesCreated; }
    public function getFailures(): array          { return $this->failures; }
}
