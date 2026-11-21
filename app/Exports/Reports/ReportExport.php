<?php

namespace App\Exports\Reports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Generic detail-report workbook. The rows always come from the same
 * ReportRegistry query that rendered the page and the headings come from the
 * controller's detailColumns(), so an export cannot drift from the table it
 * was downloaded from.
 */
class ReportExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    /**
     * @param Collection<int, mixed> $rows
     * @param array<int, array<string, mixed>> $columns
     */
    public function __construct(
        private Collection $rows,
        private array $columns,
        private string $title = 'Report',
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return array_map(fn (array $column) => $column['label'], $this->columns);
    }

    /** @param mixed $row */
    public function map($row): array
    {
        return array_map(fn (array $column) => $this->value($row, $column), $this->columns);
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31);
    }

    /** @param array<string, mixed> $column */
    private function value(mixed $row, array $column): mixed
    {
        $key = $column['key'] ?? null;
        $value = $key ? data_get($row, $key) : null;

        return match ($column['format'] ?? 'text') {
            'name' => trim(
                (data_get($row, $column['first'] ?? 'firstname') ?? '').' '.
                (data_get($row, $column['last'] ?? 'lastname') ?? '')
            ),
            'date' => $value ? Carbon::parse($value)->format('Y-m-d') : null,
            'datetime' => $value ? Carbon::parse($value)->format('Y-m-d H:i') : null,
            'time' => $value ? Carbon::parse($value)->format('H:i') : null,
            'number' => (float) ($value ?? 0),
            'currency' => (float) ($value ?? 0),
            'flag' => (int) $value === 1 ? 'Abnormal' : 'Normal',
            default => isset($column['rangeTo'])
                ? ($value ?? '').' - '.(data_get($row, $column['rangeTo']) ?? '')
                : ($value ?? '') . (
                    isset($column['suffixKey']) && data_get($row, $column['suffixKey'])
                        ? data_get($row, $column['suffixKey'])
                        : ''
                ),
        };
    }
}
