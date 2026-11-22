<?php

namespace App\Imports;

use App\Models\LabParameter;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LabParametersImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    private int $created = 0;
    private int $updated = 0;
    private array $failures = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // heading row is row 1

            $name = trim((string) ($row['name'] ?? ''));

            if ($name === '') {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => 'Parameter name is required.',
                ];
                continue;
            }

            if (strlen($name) > 255) {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => "Parameter name for row {$rowNumber} is longer than 255 characters.",
                ];
                continue;
            }

            $rawType = $row['data_type'] ?? $row['type'] ?? '';
            $dataType = $this->normalizeDataType($rawType);

            if ($dataType === null) {
                $this->failures[] = [
                    'row' => $rowNumber,
                    'reason' => "Invalid data type '{$rawType}' for '{$name}'.",
                ];
                continue;
            }

            $parameter = LabParameter::updateOrCreate(
                ['name' => $name],
                ['data_type' => $dataType]
            );

            if ($parameter->wasRecentlyCreated) {
                $this->created++;
            } else {
                $this->updated++;
            }
        }
    }

    private function normalizeDataType(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return LabParameter::DATA_TEXT;
        }

        $key = preg_replace('/[^a-z0-9]+/', '_', strtolower($value));
        $key = trim($key, '_');

        return match ($key) {
            'text' => LabParameter::DATA_TEXT,
            'long_text', 'longtext', 'textarea' => LabParameter::DATA_LONG_TEXT,
            'number', 'integer', 'int' => LabParameter::DATA_NUMBER,
            'decimal', 'float', 'double' => LabParameter::DATA_DECIMAL,
            'date' => LabParameter::DATA_DATE,
            'datetime', 'date_time', 'date_and_time', 'datetime_local' => LabParameter::DATA_DATETIME,
            default => null,
        };
    }

    public function getCreated(): int
    {
        return $this->created;
    }

    public function getUpdated(): int
    {
        return $this->updated;
    }

    public function getFailures(): array
    {
        return $this->failures;
    }
}
