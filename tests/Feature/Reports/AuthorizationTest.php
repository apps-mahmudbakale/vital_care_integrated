<?php

namespace Tests\Feature\Reports;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{0: string, 1: array<string, mixed>}> */
    private array $routes = [
        ['app.reports.index', []],
        ['app.reports.general', []],
        ['app.reports.radiology', []],
        ['app.reports.laboratory', []],
        ['app.reports.pharmacy', []],
        ['app.reports.billing', []],
        ['app.reports.radiologists', []],
        ['app.reports.revenue', []],
        ['app.reports.cashpoint-revenue', []],
        ['app.reports.cashier-end-of-day', []],
        ['app.reports.billing.cancelled', []],
        ['app.reports.billing.enrollees', []],
        ['app.reports.revenue.export', []],
        ['app.reports.cashier-end-of-day.export', []],
        ['app.reports.export', ['report' => 'billing']],
        ['app.reports.export', ['report' => 'revenue']],
        ['app.reports.export', ['report' => 'cashpoint-revenue']],
        ['app.reports.export', ['report' => 'cashier-end-of-day']],
        ['app.reports.export', ['report' => 'billing.cancelled']],
        ['app.reports.export', ['report' => 'billing.enrollees']],
        ['app.reports.export', ['report' => 'general.visits']],
        ['app.reports.export', ['report' => 'laboratory']],
        ['app.reports.export', ['report' => 'radiology']],
        ['app.reports.export', ['report' => 'pharmacy']],
        ['app.reports.export', ['report' => 'pharmacy.stock']],
    ];

    private Branch $branch;
    private Billing $billing;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('read-report', 'web');

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->billing = Billing::factory()->create(['branch_id' => $this->branch->id]);
        session(['active_branch_id' => $this->branch->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return array<string, mixed> */
    private function params(string $route, array $params): array
    {
        return in_array($route, ['app.reports.billing.cancelled.details', 'app.reports.billing.cancelled.print'], true)
            ? ['billing' => $this->billing->id]
            : $params;
    }

    public function test_every_report_page_and_export_requires_read_report(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get(route('app.reports.billing.cancelled.details', $this->billing))->assertForbidden();
        $this->get(route('app.reports.billing.cancelled.print', $this->billing))->assertForbidden();

        foreach ($this->routes as [$route, $params]) {
            $this->get(route($route, $this->params($route, $params)))->assertForbidden();
        }
    }

    public function test_read_report_allows_every_report_page_and_export(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $user->givePermissionTo(Permission::findOrCreate('read-report', 'web'));
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get(route('app.reports.billing.cancelled.details', $this->billing))->assertOk();
        $this->get(route('app.reports.billing.cancelled.print', $this->billing))->assertOk();

        foreach ($this->routes as [$route, $params]) {
            $this->get(route($route, $this->params($route, $params)))->assertOk();
        }
    }
}
