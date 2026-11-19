<?php

namespace Tests\Feature\Reports;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $routes = [
        'app.reports.index',
        'app.reports.general',
        'app.reports.radiology',
        'app.reports.laboratory',
        'app.reports.pharmacy',
        'app.reports.billing',
        'app.reports.radiologists',
        'app.reports.revenue',
        'app.reports.cashpoint-revenue',
        'app.reports.cashier-end-of-day',
        'app.reports.revenue.export',
        'app.reports.cashier-end-of-day.export',
    ];

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('read-report', 'web');

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_every_report_page_and_export_requires_read_report(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->routes as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_read_report_allows_every_report_page_and_export(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $user->givePermissionTo(Permission::findOrCreate('read-report', 'web'));
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->routes as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
