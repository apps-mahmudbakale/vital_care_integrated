<?php

namespace Tests\Feature\Reports;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DateAndBranchScopeTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $branchUser;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('read-report', 'web');

        $this->branchA = Branch::factory()->create(['is_active' => true]);
        $this->branchB = Branch::factory()->create(['is_active' => true]);

        $this->branchUser = User::factory()->create();
        $this->branchUser->branches()->attach($this->branchA);
        $this->branchUser->givePermissionTo(Permission::findOrCreate('read-report', 'web'));

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->superAdmin->givePermissionTo(Permission::findOrCreate('read-report', 'web'));
        $this->superAdmin->assignRole($superRole);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedBranch(Branch $branch, int $patients): void
    {
        for ($i = 0; $i < $patients; $i++) {
            $patient = Patient::factory()->create(['branch_id' => $branch->id]);

            CheckIn::create([
                'patient_id' => $patient->id,
                'branch_id' => $branch->id,
                'check_in_date' => today(),
            ]);

            $bill = Billing::factory()->create([
                'branch_id' => $branch->id,
                'user_id' => $patient->id,
                'amount' => 1000,
                'status' => Billing::STATUS_UNPAID,
            ]);
            Payment::create([
                'billing_id' => $bill->id,
                'paying_amount' => 500,
                'payment_method' => 'Cash',
            ]);
        }
    }

    private function filter(array $params = []): ReportFilter
    {
        return ReportFilter::fromRequest(Request::create('/', 'GET', array_merge([
            'start_date' => today()->startOfMonth()->toDateString(),
            'end_date' => today()->endOfMonth()->toDateString(),
        ], $params)));
    }

    public function test_general_report_is_scoped_to_the_active_branch(): void
    {
        $this->seedBranch($this->branchA, 2);
        $this->seedBranch($this->branchB, 1);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $data = app(ReportRegistry::class)->get('general')->run($this->filter());

        $this->assertSame(2, $data['total_patients']);
        $this->assertSame(2, $data['total_check_ins']);
        $this->assertSame(1000.0, (float) $data['total_revenue']);
        $this->assertSame(2000.0, (float) $data['total_billings']);
        $this->assertSame(2000.0, (float) $data['outstanding_balance']);
    }

    public function test_super_admin_can_select_a_branch_or_see_every_branch(): void
    {
        $this->seedBranch($this->branchA, 2);
        $this->seedBranch($this->branchB, 1);

        $this->actingAs($this->superAdmin);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);

        $all = $registry->get('general')->run($this->filter());
        $this->assertSame(3, $all['total_patients']);

        $selected = $registry->get('general')->run($this->filter(['branch_id' => $this->branchB->id]));
        $this->assertSame(1, $selected['total_patients']);
        $this->assertSame(500.0, (float) $selected['total_revenue']);
    }

    public function test_dashboard_quick_stats_come_from_the_registry_not_the_view(): void
    {
        $this->seedBranch($this->branchA, 2);
        $this->seedBranch($this->branchB, 1);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $stats = app(ReportRegistry::class)->get('dashboard')->run($this->filter());

        $this->assertSame(2, $stats['check_ins_today']);
        $this->assertSame(1000.0, (float) $stats['revenue_today']);
        $this->assertSame(2, $stats['total_patients']);

        $this->get(route('app.reports.index'))->assertOk()->assertSee("Today's Check-ins");
    }

    public function test_invalid_date_order_is_rejected_on_report_pages(): void
    {
        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $this->get(route('app.reports.general', [
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->toDateString(),
        ]))->assertSessionHasErrors('date_range');
    }
}
