<?php

namespace Tests\Unit\Reports;

use App\Models\Patient;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReportFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_dates_expand_to_full_day_bounds(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
        ]));

        $this->assertSame('2026-11-01 00:00:00', $filter->start->toDateTimeString());
        $this->assertSame('2026-11-30 23:59:59', $filter->end->toDateTimeString());
        $this->assertSame([$filter->start, $filter->end], $filter->dateRange());
    }

    public function test_reversed_dates_are_rejected(): void
    {
        $this->expectException(ValidationException::class);

        ReportFilter::fromRequest(Request::create('/', 'GET', [
            'start_date' => '2026-11-30',
            'end_date' => '2026-11-01',
        ]));
    }

    public function test_unknown_filters_are_dropped(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'service' => 'Dialysis',
            'whereRaw' => '1=1',
            'branch_id' => '7',
        ]));

        $this->assertSame('Dialysis', $filter->get('service'));
        $this->assertNull($filter->get('whereRaw'));
        $this->assertSame(['service' => 'Dialysis'], $filter->filters);
        $this->assertSame(7, $filter->branchId);
    }

    public function test_phase_two_detail_filters_are_whitelisted_and_page_is_parsed(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'clinic_id' => 3,
            'specialty_id' => 4,
            'gender' => 'Female',
            'ward_id' => 5,
            'outcome' => 'recovered',
            'plan_id' => 6,
            'category' => 7,
            'test_id' => 8,
            'store_id' => 9,
            'vital_reference_id' => 10,
            'abnormal' => '1',
            'diagnosis_id' => 11,
            'doctor_id' => 12,
            'priority' => 'Urgent',
            'drop_table' => 'patients',
            'page' => '3',
        ]));

        $this->assertSame(3, $filter->page);
        $this->assertSame('Female', $filter->get('gender'));
        $this->assertSame('Urgent', $filter->get('priority'));
        $this->assertTrue($filter->has('abnormal'));
        $this->assertFalse($filter->has('status'));
        $this->assertNull($filter->get('drop_table'));
        $this->assertCount(14, $filter->filters);
    }

    public function test_phase_five_specialty_filters_are_whitelisted(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'package_id' => 2,
            'enrollment_id' => 3,
            'station_id' => 4,
            'machine_id' => 5,
            'procedure_id' => 6,
            'status' => 'all',
            'drop_table' => 'patients',
        ]));

        $this->assertSame(2, $filter->get('package_id'));
        $this->assertSame(3, $filter->get('enrollment_id'));
        $this->assertSame(4, $filter->get('station_id'));
        $this->assertSame(5, $filter->get('machine_id'));
        $this->assertSame(6, $filter->get('procedure_id'));
        $this->assertSame('all', $filter->get('status'));
        $this->assertNull($filter->get('drop_table'));
        $this->assertCount(6, $filter->filters);
    }

    public function test_branch_scope_uses_the_active_branch_for_regular_users(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/'));
        session(['active_branch_id' => 42]);

        $query = $filter->applyBranchScope(Patient::query(), 'patients.branch_id');

        $this->assertStringContainsString('"patients"."branch_id" = ?', $query->toSql());
        $this->assertContains(42, $query->getBindings());
    }

    public function test_cashier_date_input_builds_a_single_full_day(): void
    {
        $filter = ReportFilter::fromDateRequest(Request::create('/', 'GET', ['date' => '2026-11-18']));

        $this->assertSame('2026-11-18 00:00:00', $filter->start->toDateTimeString());
        $this->assertSame('2026-11-18 23:59:59', $filter->end->toDateTimeString());
    }

    public function test_export_filter_keeps_every_filter_and_uses_one_large_page(): void
    {
        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'branch_id' => '7',
            'cashpoint_id' => '2',
            'dependent' => 'Yes',
            'page' => '4',
        ]));

        $export = $filter->forExport();

        $this->assertSame($filter->start->toDateTimeString(), $export->start->toDateTimeString());
        $this->assertSame($filter->end->toDateTimeString(), $export->end->toDateTimeString());
        $this->assertSame(7, $export->branchId);
        $this->assertSame($filter->filters, $export->filters);
        $this->assertSame(1, $export->page);
        $this->assertSame(ReportFilter::EXPORT_PER_PAGE, $export->perPage);
        $this->assertSame(15, $filter->perPage);
    }
}
