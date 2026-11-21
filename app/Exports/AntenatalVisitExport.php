<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Visit-summary workbook. Rows are prepared by AntenatalReportService so the
 * exported figures use the same coverage/payment logic as the on-screen views.
 */
class AntenatalVisitExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    /** @param Collection<int, array<string, mixed>> $rows */
    public function __construct(private Collection $rows) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'Visit No',
            'Visit Date',
            'Enrollment No',
            'Patient',
            'Hospital No',
            'Package',
            'Weight (kg)',
            'BP',
            'Pulse',
            'Temp',
            'Fundal Height (cm)',
            'Fetal Heart Rate',
            'Presentation',
            'Lie',
            'Engagement',
            'Complaint',
            'Assessment',
            'Plan',
            'Follow-up Date',
            'Diagnoses',
            'Investigations',
            'Prescriptions',
            'Fulfilment Locations',
            'Recorded By',
            'Status',
        ];
    }

    /** @param array<string, mixed> $row */
    public function map($row): array
    {
        return [
            $row['visit_no'] ?? null,
            $row['visit_date'] ?? null,
            $row['enrollment_no'] ?? null,
            $row['patient'] ?? null,
            $row['hospital_no'] ?? null,
            $row['package'] ?? null,
            $row['weight_kg'] ?? null,
            $row['blood_pressure'] ?? null,
            $row['pulse'] ?? null,
            $row['temperature'] ?? null,
            $row['fundal_height_cm'] ?? null,
            $row['fetal_heart_rate'] ?? null,
            $row['presentation'] ?? null,
            $row['lie'] ?? null,
            $row['engagement'] ?? null,
            $row['complaint'] ?? null,
            $row['assessment'] ?? null,
            $row['plan'] ?? null,
            $row['follow_up_date'] ?? null,
            $row['diagnoses'] ?? null,
            $row['investigations'] ?? null,
            $row['prescriptions'] ?? null,
            $row['fulfilment_locations'] ?? null,
            $row['author'] ?? null,
            $row['status'] ?? null,
        ];
    }

    public function title(): string
    {
        return 'Antenatal Visits';
    }
}
