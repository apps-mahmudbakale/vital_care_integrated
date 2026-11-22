<?php

namespace App\Imports;

use App\Models\LabCategory;
use App\Models\LabTest;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LabTestsImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private int $created = 0;
    private int $updated = 0;
    private int $categoriesCreated = 0;
    private array $failures = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // heading row is row 1

            $name = trim((string) ($row['name'] ?? ''));
            $categoryName = trim((string) ($row['category'] ?? ''));

            if ($name === '') {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => 'Test name is required.',
                ];
                continue;
            }

            if ($categoryName === '') {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => "Category is required for '{$name}'.",
                ];
                continue;
            }

            $priceValue = $row['default_price'] ?? $row['price'] ?? 0;
            $price = $this->normalizePrice($priceValue);

            if ($price === null) {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => "Invalid price '{$priceValue}' for '{$name}'.",
                ];
                continue;
            }

            $category = LabCategory::firstOrCreate(['name' => $categoryName]);

            if ($category->wasRecentlyCreated) {
                $this->categoriesCreated++;
            }

            $test = LabTest::updateOrCreate(
                [
                    'name' => $name,
                    'lab_category_id' => $category->id,
                ],
                [
                    'price' => $price,
                    'description' => trim((string) ($row['description'] ?? '')) ?: null,
                    'template_id' => null,
                ]
            );

            if ($test->wasRecentlyCreated) {
                $this->created++;
            } else {
                $this->updated++;
            }
        }
    }

    private function normalizePrice(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleaned = preg_replace('/[^0-9.\-]/', '', (string) $value);

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    public function getCreated(): int
    {
        return $this->created;
    }

    public function getUpdated(): int
    {
        return $this->updated;
    }

    public function getCategoriesCreated(): int
    {
        return $this->categoriesCreated;
    }

    public function getFailures(): array
    {
        return $this->failures;
    }
}
