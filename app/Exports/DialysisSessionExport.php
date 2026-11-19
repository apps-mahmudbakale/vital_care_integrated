<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Session summary workbook. Rows are prepared by DialysisReportService so the
 * spreadsheet matches the printable summary exactly.
 */
class DialysisSessionExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    /** @param Collection<int, array<string, mixed>> $rows */
    public function __construct(private Collection $rows) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['Section', 'Item', 'Value'];
    }

    /** @param array<string, mixed> $row */
    public function map($row): array
    {
        return [
            $row['section'] ?? null,
            $row['item'] ?? null,
            $row['value'] ?? null,
        ];
    }

    public function title(): string
    {
        return 'Dialysis Session Summary';
    }
}
