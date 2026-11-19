<?php

namespace Tests\Feature\Reports;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoGroup;
use App\Models\HmoPlan;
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

class FinancialReportsTest extends TestCase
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

    private function cancelledBill(Branch $branch, array $overrides = []): Billing
    {
        $patient = Patient::factory()->create([
            'branch_id' => $branch->id,
            'hospital_no' => 'PT-'.$branch->id.'-'.rand(1000, 9999),
        ]);

        return Billing::factory()->create(array_merge([
            'branch_id' => $branch->id,
            'user_id' => $patient->id,
            'service' => 'laboratory:Full Blood Count',
            'amount' => 1000,
            'payable_amount' => 1000,
            'written_off_amount' => 200,
            'cancelled_reason' => 'Duplicate charge',
            'status' => Billing::STATUS_VOID,
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_cancelled_bills_are_branch_scoped_and_match_the_filter(): void
    {
        $branchABill = $this->cancelledBill($this->branchA);
        $this->cancelledBill($this->branchB);
        $this->cancelledBill($this->branchA, ['service' => 'pharmacy:Paracetamol']);

        $registry = app(ReportRegistry::class);

        $data = $registry->get('billing.cancelled')->run($this->filter());
        $this->assertSame(2, $data['total_cancelled']);
        $this->assertSame(2000.0, (float) $data['total_amount']);
        $this->assertSame(400.0, (float) $data['total_written_off']);
        $this->assertSame(2, $data['rows']->total());

        $lab = $registry->get('billing.cancelled')->run($this->filter(['service' => 'laboratory']));
        $this->assertSame(1, $lab['total_cancelled']);
        $this->assertSame($branchABill->id, $lab['rows']->first()->id);

        $this->actingAs($this->superAdmin);
        $all = $registry->get('billing.cancelled')->run($this->filter());
        $this->assertSame(3, $all['total_cancelled']);
    }

    public function test_cancelled_bill_details_and_print_are_authorised_and_branch_scoped(): void
    {
        $bill = $this->cancelledBill($this->branchA);
        $otherBranchBill = $this->cancelledBill($this->branchB);

        Payment::create([
            'billing_id' => $bill->id,
            'bill_ref' => $bill->bill_ref,
            'paying_amount' => 250,
            'payment_method' => 'Cash',
            'user_id' => $this->branchUser->id,
        ]);

        $this->get(route('app.reports.billing.cancelled.details', $bill))
            ->assertOk()
            ->assertJsonPath('cancelled_reason', 'Duplicate charge')
            ->assertJsonPath('written_off_amount', 200)
            ->assertJsonCount(1, 'payments');

        $this->get(route('app.reports.billing.cancelled.print', $bill))
            ->assertOk()
            ->assertSee('Duplicate charge')
            ->assertSee('1,000.00')
            ->assertSee('250.00');

        $this->get(route('app.reports.billing.cancelled.details', $otherBranchBill))->assertNotFound();
        $this->get(route('app.reports.billing.cancelled.print', $otherBranchBill))->assertNotFound();

        $this->actingAs($this->superAdmin);
        $this->get(route('app.reports.billing.cancelled.details', $otherBranchBill))->assertOk();
    }

    public function test_cancelled_bills_page_and_export_render_without_chart_js(): void
    {
        $this->cancelledBill($this->branchA);

        $this->get(route('app.reports.billing.cancelled', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Cancelled Bills')
            ->assertSee('Duplicate charge')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');

        $export = $this->get(route('app.reports.export', [
            'report' => 'billing.cancelled',
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]));
        $export->assertOk();
        $this->assertStringContainsString('spreadsheetml', $export->headers->get('content-type'));
    }

    public function test_insurance_enrollee_counts_and_filters_match_the_register(): void
    {
        $groupA = HmoGroup::create(['name' => 'Acme HMO', 'phone' => '0800', 'email' => 'a@example.com', 'address' => 'Lagos']);
        $groupB = HmoGroup::create(['name' => 'Beta HMO', 'phone' => '0801', 'email' => 'b@example.com', 'address' => 'Abuja']);
        $planA = HmoPlan::factory()->create(['name' => 'Gold Plan', 'hmo_id' => $groupA->id]);
        $planB = HmoPlan::factory()->create(['name' => 'Silver Plan', 'hmo_id' => $groupB->id]);

        Patient::factory()->create([
            'branch_id' => $this->branchA->id,
            'hmo_plan_id' => $planA->id,
            'dependent' => 'No',
            'member_no' => 'MEM-1',
        ]);
        Patient::factory()->create([
            'branch_id' => $this->branchA->id,
            'hmo_plan_id' => $planA->id,
            'dependent' => 'Yes',
            'member_no' => 'MEM-2',
        ]);
        Patient::factory()->create([
            'branch_id' => $this->branchB->id,
            'hmo_plan_id' => $planB->id,
            'dependent' => 'No',
            'member_no' => 'MEM-3',
        ]);
        Patient::factory()->create(['branch_id' => $this->branchA->id, 'hmo_plan_id' => null]);

        $registry = app(ReportRegistry::class);

        $data = $registry->get('billing.enrollees')->run($this->filter());
        $this->assertSame(2, $data['total_enrollees']);
        $this->assertSame(1, $data['primary_count']);
        $this->assertSame(1, $data['dependent_count']);
        $this->assertSame(2, $data['rows']->total());
        $this->assertSame(2, (int) $data['groups']->first()->count);

        $dependents = $registry->get('billing.enrollees')->run($this->filter(['dependent' => 'Yes']));
        $this->assertSame(1, $dependents['total_enrollees']);

        $gold = $registry->get('billing.enrollees')->run($this->filter(['plan_id' => $planA->id]));
        $this->assertSame(2, $gold['total_enrollees']);

        $this->get(route('app.reports.billing.enrollees'))->assertOk()->assertSee('Gold Plan')->assertSee('MEM-1');

        $this->actingAs($this->superAdmin);
        $all = $registry->get('billing.enrollees')->run($this->filter());
        $this->assertSame(3, $all['total_enrollees']);
    }

    public function test_billing_overview_renders_the_shared_detail_table(): void
    {
        $patient = Patient::factory()->create(['branch_id' => $this->branchA->id]);
        Billing::factory()->create([
            'branch_id' => $this->branchA->id,
            'user_id' => $patient->id,
            'service' => 'laboratory:Full Blood Count',
            'amount' => 1500,
            'payable_amount' => 1500,
            'created_at' => now(),
        ]);

        $this->get(route('app.reports.billing'))
            ->assertOk()
            ->assertSee('laboratory:Full Blood Count')
            ->assertSee('1,500.00')
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js');
    }
}
