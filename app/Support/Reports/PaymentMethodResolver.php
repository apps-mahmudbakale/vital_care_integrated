<?php

namespace App\Support\Reports;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The legacy `payments.payment_method` column stores either the method name
 * ("Cash") or the numeric payment_methods.id as a string ("1"). The reports
 * used to resolve that in several different places, which let the same method
 * appear twice and let page/export totals drift. This resolver is the one
 * place that knows how to read the column.
 */
final class PaymentMethodResolver
{
    /** @var array<int, string>|null */
    private ?array $names = null;

    /** @return array<int, string> */
    private function names(): array
    {
        return $this->names ??= PaymentMethod::query()->pluck('name', 'id')->all();
    }

    public function name(mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'Unknown';
        }

        if (is_numeric($value)) {
            return $this->names()[(int) $value] ?? (string) $value;
        }

        return (string) $value;
    }

    /**
     * Collapse rows grouped by the raw column into one row per resolved name.
     *
     * @param Collection<int, object> $rows rows carrying payment_method/total/count
     */
    public function consolidate(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn ($row) => $this->name($row->payment_method ?? null))
            ->map(fn (Collection $group, string $name) => (object) [
                'method_name' => $name,
                'total' => (float) $group->sum('total'),
                'count' => (int) $group->sum('count'),
            ])
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Restrict a query to a selected payment method, matching both the legacy
     * name and the legacy numeric ID representation.
     *
     * @param Builder|\Illuminate\Database\Query\Builder $query
     */
    public function applyFilter($query, string $column, mixed $methodId): void
    {
        if ($methodId === null || $methodId === '') {
            return;
        }

        $name = $this->name($methodId);

        $query->where(function ($q) use ($column, $methodId, $name) {
            $q->where($column, $name)
                ->orWhere($column, (string) $methodId);
        });
    }
}
