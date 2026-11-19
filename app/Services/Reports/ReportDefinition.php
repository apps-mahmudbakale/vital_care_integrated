<?php

namespace App\Services\Reports;

use App\Support\Reports\ReportFilter;
use Closure;

/**
 * One report = one query. The page, any export and any test read the same
 * result set by calling run() with the same ReportFilter.
 */
final class ReportDefinition
{
    /**
     * @param Closure(ReportFilter): mixed $query
     * @param array<int, string> $columns
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Closure $query,
        public readonly array $columns = [],
        public readonly ?string $exportClass = null,
        public readonly ?string $view = null,
    ) {}

    public function run(ReportFilter $filter): mixed
    {
        return ($this->query)($filter);
    }
}
