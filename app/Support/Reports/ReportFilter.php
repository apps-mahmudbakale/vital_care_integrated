<?php

namespace App\Support\Reports;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The single date/branch/whitelist parser for every report and export.
 *
 * Date inputs are expanded to full-day bounds (start 00:00:00, end 23:59:59)
 * so an on-screen total and its export cannot disagree by a few hours. A
 * selected branch is authoritative; otherwise BranchScope semantics are
 * mirrored: super-admins see all branches, everyone else sees their active
 * branch.
 */
final class ReportFilter
{
    /** Only these request keys may reach a report query. */
    public const ALLOWED_FILTERS = [
        'cashpoint_id',
        'service',
        'payment_method_id',
        'status',
        'bill_type',
        'user_id',
        // Phase 2 detail-table filters.
        'clinic_id',
        'specialty_id',
        'gender',
        'ward_id',
        'outcome',
        'plan_id',
        'category',
        'test_id',
        'store_id',
        'vital_reference_id',
        'abnormal',
        'diagnosis_id',
        'doctor_id',
        'priority',
        // Phase 3 financial/enrollee filters.
        'dependent',
        // Phase 5 specialty report filters.
        'package_id',
        'enrollment_id',
        'station_id',
        'machine_id',
        'procedure_id',
    ];

    public const PER_PAGE = 15;

    /** A page size large enough to stream every row of a report for export. */
    public const EXPORT_PER_PAGE = 100000;

    /** @param array<string, mixed> $filters */
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly ?int $branchId = null,
        public readonly array $filters = [],
        public readonly int $page = 1,
        public readonly int $perPage = self::PER_PAGE,
    ) {}

    public static function fromRequest(
        Request $request,
        ?Carbon $defaultStart = null,
        ?Carbon $defaultEnd = null,
        string $startKey = 'start_date',
        string $endKey = 'end_date',
    ): self {
        $rawStart = $request->input($startKey);
        $rawEnd = $request->input($endKey);

        $validator = Validator::make([$startKey => $rawStart, $endKey => $rawEnd], [
            $startKey => ['nullable', 'date'],
            $endKey => ['nullable', 'date'],
        ]);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'date_range' => 'Enter valid start and end dates.',
            ]);
        }

        $start = $rawStart
            ? Carbon::parse($rawStart)->startOfDay()
            : ($defaultStart ?: Carbon::now()->startOfMonth()->startOfDay());
        $end = $rawEnd
            ? Carbon::parse($rawEnd)->endOfDay()
            : ($defaultEnd ?: Carbon::now()->endOfMonth()->endOfDay());

        if ($start->greaterThan($end)) {
            throw ValidationException::withMessages([
                'date_range' => 'The start date must not be after the end date.',
            ]);
        }

        $rawBranch = $request->input('branch_id');
        $branchId = ($rawBranch === null || $rawBranch === '') ? null : (int) $rawBranch;

        $filters = [];
        foreach (self::ALLOWED_FILTERS as $key) {
            $value = $request->input($key);
            if ($value !== null && $value !== '') {
                $filters[$key] = $value;
            }
        }

        $page = $request->input('page');

        return new self(
            $start,
            $end,
            $branchId,
            $filters,
            max(1, (int) $page),
        );
    }

    /**
     * Build a single-day filter from a lone `date` input while keeping every
     * other filter intact. Used by cashier end-of-day, whose URL has always
     * been `?date=YYYY-MM-DD`.
     */
    public static function fromDateRequest(Request $request, string $key = 'date'): self
    {
        return self::fromRequest(
            $request,
            Carbon::today()->startOfDay(),
            Carbon::today()->endOfDay(),
            $key,
            $key,
        );
    }

    /**
     * The same filters with every row on one page, so an export can reuse the
     * exact query that produced the on-screen table.
     */
    public function forExport(): self
    {
        return new self(
            $this->start,
            $this->end,
            $this->branchId,
            $this->filters,
            1,
            self::EXPORT_PER_PAGE,
        );
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function dateRange(): array
    {
        return [$this->start, $this->end];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->filters[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        $value = $this->get($key);

        return $value !== null && $value !== '';
    }

    /**
     * Apply the branch rule to a query. Pass a qualified column (for example
     * 'billings.branch_id') when the query joins more than one table.
     *
     * @template T of Builder|\Illuminate\Database\Query\Builder
     * @param T $query
     * @return T
     */
    public function applyBranchScope($query, string $column = 'branch_id')
    {
        $branchId = $this->branchId;

        if ($branchId === null && !(auth()->check() && auth()->user()->hasRole('super-admin'))) {
            $branchId = session('active_branch_id');
        }

        return $branchId ? $query->where($column, $branchId) : $query;
    }

    public function isSuperAdmin(): bool
    {
        return auth()->check() && auth()->user()->hasRole('super-admin');
    }
}
