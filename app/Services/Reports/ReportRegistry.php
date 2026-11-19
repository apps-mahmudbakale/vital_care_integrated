<?php

namespace App\Services\Reports;

use App\Models\Billing;
use App\Models\CheckIn;
use App\Models\Patient;
use App\Models\Payment;
use App\Support\Reports\ReportFilter;
use Illuminate\Support\Collection;

/**
 * Registry of report queries. Adding a report means adding one definition
 * here; callers only ever ask for a key and supply a ReportFilter.
 *
 * Phase 1 registers the dashboard and general reports. Later phases add the
 * departmental and financial reports to the same registry.
 */
final class ReportRegistry
{
    /** @var array<string, ReportDefinition> */
    private array $definitions = [];

    public function __construct()
    {
        $this->register(new ReportDefinition(
            key: 'dashboard',
            label: 'Reports dashboard',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $checkIns = $filter->applyBranchScope(CheckIn::query(), 'check_ins.branch_id');
                $payments = Payment::query()->join('billings', 'payments.billing_id', '=', 'billings.id');
                $filter->applyBranchScope($payments, 'billings.branch_id');

                return [
                    'check_ins_today' => $checkIns->whereBetween('check_ins.check_in_date', [$start, $end])->count(),
                    'revenue_today' => $payments->whereBetween('payments.created_at', [$start, $end])->sum('payments.paying_amount'),
                    'total_patients' => $filter->applyBranchScope(Patient::query(), 'patients.branch_id')->count(),
                ];
            },
            columns: ['Metric', 'Value'],
            view: 'reports.index',
        ));

        $this->register(new ReportDefinition(
            key: 'general',
            label: 'General report',
            query: function (ReportFilter $filter): array {
                [$start, $end] = $filter->dateRange();

                $patients = $filter->applyBranchScope(Patient::query(), 'patients.branch_id');
                $checkIns = $filter->applyBranchScope(CheckIn::query(), 'check_ins.branch_id');
                $billings = $filter->applyBranchScope(Billing::query(), 'billings.branch_id');
                $payments = Payment::query()->join('billings', 'payments.billing_id', '=', 'billings.id');
                $filter->applyBranchScope($payments, 'billings.branch_id');

                return [
                    'total_patients' => (clone $patients)->whereBetween('patients.created_at', [$start, $end])->count(),
                    'total_check_ins' => (clone $checkIns)->whereBetween('check_ins.check_in_date', [$start, $end])->count(),
                    'total_revenue' => $payments->whereBetween('payments.created_at', [$start, $end])->sum('payments.paying_amount'),
                    'total_billings' => (clone $billings)->whereBetween('billings.created_at', [$start, $end])->sum('billings.amount'),
                    'outstanding_balance' => (clone $billings)->unsettled()->sum('billings.amount'),
                    'patients_by_gender' => (clone $patients)->selectRaw('patients.gender, COUNT(*) as count')
                        ->whereBetween('patients.created_at', [$start, $end])
                        ->groupBy('patients.gender')
                        ->get(),
                    'daily_check_ins' => (clone $checkIns)->selectRaw('DATE(check_ins.check_in_date) as date, COUNT(*) as count')
                        ->whereBetween('check_ins.check_in_date', [$start, $end])
                        ->groupBy('date')
                        ->orderBy('date')
                        ->get(),
                ];
            },
            columns: ['Metric', 'Value'],
            view: 'reports.general',
        ));
    }

    public function register(ReportDefinition $definition): void
    {
        $this->definitions[$definition->key] = $definition;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    public function get(string $key): ReportDefinition
    {
        if (!$this->has($key)) {
            throw new \InvalidArgumentException("Unknown report [{$key}].");
        }

        return $this->definitions[$key];
    }

    /** @return Collection<int, ReportDefinition> */
    public function all(): Collection
    {
        return collect(array_values($this->definitions));
    }
}
