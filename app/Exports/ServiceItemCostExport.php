<?php

namespace App\Exports;

use App\Models\ServiceItemCost;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ServiceItemCostExport implements FromQuery, WithHeadings, WithMapping, WithTitle, ShouldAutoSize
{
    public function __construct(
        private int $planId,
        private ?string $category = null
    ) {}

    public function query()
    {
        $query = ServiceItemCost::with('serviceItem')
            ->where('plan_id', $this->planId);

        if ($this->category) {
            $query->whereHas('serviceItem', fn ($q) => $q->where('category', $this->category));
        }

        return $query->orderBy('service_item_id');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Service Name',
            'Category',
            'Price',
            'Follow Up',
            'Theatre',
            'Anaesthesia',
            'Surgeon',
            'Other',
            'Co-Pay %',
            'Capitated',
        ];
    }

    public function map($cost): array
    {
        return [
            $cost->service_item_id,
            $cost->serviceItem->description ?? '',
            $cost->serviceItem->category ?? '',
            $cost->price,
            $cost->follow_up,
            $cost->theatre,
            $cost->anaesthesia,
            $cost->surgeon,
            $cost->other,
            $cost->co_pay,
            $cost->capitated ? 'TRUE' : 'FALSE',
        ];
    }

    public function title(): string
    {
        return 'Plan Services';
    }
}
