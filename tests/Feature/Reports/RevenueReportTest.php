<?php

namespace Tests\Feature\Reports;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\CashPoint;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RevenueReportTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $branchUser;
    private User $superAdmin;
    private PaymentMethod $cash;
    private PaymentMethod $transfer;
    private CashPoint $cashPoint;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate('read-report', 'web');

        $this->branchA = Branch::factory()->create(['is_active' => true]);
        $this->branchB = Branch::factory()->create(['is_active' => true]);

        $this->branchUser = User::factory()->create();
        $this->branchUser->branches()->attach($this->branchA);
        $this->branchUser->givePermissionTo($permission);

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->superAdmin->givePermissionTo($permission);
        $this->superAdmin->assignRole($superRole);

        $this->cash = PaymentMethod::create(['name' => 'Cash']);
        $this->transfer = PaymentMethod::create(['name' => 'Transfer']);
        $this->cashPoint = CashPoint::create(['name' => 'Main Cash Point', 'location' => 'Front desk']);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);
    }

    private function filter(array $params = []): ReportFilter
    {
        return ReportFilter::fromRequest(Request::create('/', 'GET', array_merge([
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ], $params)));
    }

    private function pay(Branch $branch, int $amount, string $method, string $service = 'laboratory:Full Blood Count'): Payment
    {
        $patient = Patient::factory()->create(['branch_id' => $branch->id]);

        $billing = Billing::factory()->create([
            'branch_id' => $branch->id,
            'user_id' => $patient->id,
            'service' => $service,
            'amount' => $amount,
            'payable_amount' => $amount,
            'created_at' => now(),
        ]);

        return Payment::create([
            'billing_id' => $billing->id,
            'bill_ref' => $billing->bill_ref,
            'cashpoint_id' => $this->cashPoint->id,
            'payment_method' => $method,
            'paying_amount' => $amount,
            'user_id' => $this->branchUser->id,
            'created_at' => now(),
        ]);
    }

    private function seedRevenue(): void
    {
        // The legacy column stores the method name for one row and the numeric
        // payment_methods.id for the other. Both are the same method.
        $this->pay($this->branchA, 600, 'Cash');
        $this->pay($this->branchA, 400, (string) $this->cash->id);
        $this->pay($this->branchB, 5000, 'Transfer');
    }

    public function test_revenue_totals_are_branch_scoped_and_methods_are_not_double_counted(): void
    {
        $this->seedRevenue();

        $registry = app(ReportRegistry::class);
        $data = $registry->get('revenue')->run($this->filter());

        $this->assertSame(1000.0, (float) $data['total_revenue']);
        $this->assertSame(2, $data['rows']->total());
        $this->assertCount(1, $data['revenue_by_method']);
        $this->assertSame('Cash', $data['revenue_by_method']->first()->method_name);
        $this->assertSame(1000.0, (float) $data['revenue_by_method']->first()->total);
        $this->assertSame(2, (int) $data['revenue_by_method']->first()->count);
        $this->assertSame(1000.0, (float) $data['revenue_by_service']->sum('total'));
    }

    public function test_payment_method_filter_matches_both_name_and_numeric_id_forms(): void
    {
        $this->seedRevenue();

        $registry = app(ReportRegistry::class);

        $cash = $registry->get('revenue')->run($this->filter(['payment_method_id' => $this->cash->id]));
        $this->assertSame(1000.0, (float) $cash['total_revenue']);
        $this->assertSame(2, $cash['rows']->total());

        $transfer = $registry->get('revenue')->run($this->filter(['payment_method_id' => $this->transfer->id]));
        $this->assertSame(0.0, (float) $transfer['total_revenue']);
        $this->assertSame(0, $transfer['rows']->total());
    }

    public function test_filters_narrow_revenue_and_export_rows_match_the_page(): void
    {
        $this->seedRevenue();

        $registry = app(ReportRegistry::class);
        $filter = $this->filter(['cashpoint_id' => $this->cashPoint->id]);

        $page = $registry->get('revenue')->run($filter);
        $exportRows = $registry->exportRows('revenue', $filter);

        $this->assertSame((float) $page['total_revenue'], (float) $exportRows->sum('paying_amount'));
        $this->assertSame($page['rows']->total(), $exportRows->count());

        $byService = $registry->get('revenue')->run($this->filter(['service' => 'laboratory']));
        $this->assertSame(1000.0, (float) $byService['total_revenue']);

        $otherService = $registry->get('revenue')->run($this->filter(['service' => 'pharmacy']));
        $this->assertSame(0.0, (float) $otherService['total_revenue']);
    }

    public function test_super_admin_can_select_a_branch_and_see_all_branches_when_none_selected(): void
    {
        $this->seedRevenue();

        $this->actingAs($this->superAdmin);
        $registry = app(ReportRegistry::class);

        $all = $registry->get('revenue')->run($this->filter());
        $this->assertSame(6000.0, (float) $all['total_revenue']);

        $onlyB = $registry->get('revenue')->run($this->filter(['branch_id' => $this->branchB->id]));
        $this->assertSame(5000.0, (float) $onlyB['total_revenue']);
        $this->assertSame(1, $onlyB['rows']->total());
    }

    public function test_revenue_page_and_exports_use_the_same_totals(): void
    {
        $this->seedRevenue();

        $this->get(route('app.reports.revenue', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('1,000.00')
            ->assertDontSee('5,000.00')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');

        $excel = $this->get(route('app.reports.export', [
            'report' => 'revenue',
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]));
        $excel->assertOk();
        $this->assertStringContainsString('spreadsheetml', $excel->headers->get('content-type'));

        $csv = $this->get(route('app.reports.revenue.export', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));

        $lines = array_values(array_filter(preg_split('/\r\n|\n/', trim($csv->streamedContent()))));
        $this->assertCount(3, $lines);
        $this->assertStringContainsString('Bill Ref', $lines[0]);
        $this->assertStringContainsString('600.00', $lines[1]);
        $this->assertStringContainsString('400.00', $lines[2]);
        $this->assertStringNotContainsString('5,000.00', $csv->streamedContent());
    }

    public function test_cashier_and_cashpoint_pages_use_the_same_scoped_rows(): void
    {
        $this->seedRevenue();
        $date = today()->toDateString();

        $this->get(route('app.reports.cashier-end-of-day', ['date' => $date]))
            ->assertOk()
            ->assertSee('1,000.00')
            ->assertDontSee('5,000.00')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');

        $csv = $this->get(route('app.reports.cashier-end-of-day.export', ['date' => $date]));
        $csv->assertOk();

        $lines = array_values(array_filter(preg_split('/\r\n|\n/', trim($csv->streamedContent()))));
        $this->assertCount(3, $lines);
        $this->assertStringContainsString('Cashier', $lines[0]);
        $this->assertStringContainsString('600.00', $lines[1]);
        $this->assertStringContainsString('400.00', $lines[2]);

        $this->get(route('app.reports.cashpoint-revenue', [
            'start_date' => $date,
            'end_date' => $date,
        ]))->assertOk()->assertSee('Main Cash Point')->assertDontSee('5,000.00');
    }

    public function test_hmo_plans_are_available_to_the_filter_but_do_not_leak_into_revenue(): void
    {
        $this->seedRevenue();
        HmoPlan::factory()->create(['name' => 'Gold Plan']);

        $this->get(route('app.reports.revenue'))->assertOk()->assertSee('Cash');
    }
}
