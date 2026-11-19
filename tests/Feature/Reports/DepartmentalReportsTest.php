<?php

namespace Tests\Feature\Reports;

use App\Models\Branch;
use App\Models\Drug;
use App\Models\DrugBatch;
use App\Models\DrugCategory;
use App\Models\DrugGeneric;
use App\Models\DrugRequest;
use App\Models\LabCategory;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\PharmacyStore;
use App\Models\RadiologyCategory;
use App\Models\RadiologyRequest;
use App\Models\RadiologyTest;
use App\Models\User;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DepartmentalReportsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $branchUser;
    private User $superAdmin;
    private LabTest $labTest;
    private LabCategory $labCategory;
    private RadiologyTest $radiologyTest;
    private RadiologyCategory $radiologyCategory;
    private PharmacyStore $storeA;
    private Drug $drug;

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

        $this->labCategory = LabCategory::create(['name' => 'Haematology']);
        $this->labTest = LabTest::create([
            'name' => 'Full Blood Count',
            'lab_category_id' => $this->labCategory->id,
            'price' => 1000,
        ]);
        $this->radiologyCategory = RadiologyCategory::create(['name' => 'X-Ray']);
        $this->radiologyTest = RadiologyTest::create([
            'name' => 'Chest X-Ray',
            'radiology_category_id' => $this->radiologyCategory->id,
            'price' => 2000,
        ]);

        $this->storeA = PharmacyStore::create(['name' => 'Main Pharmacy', 'branch_id' => $this->branchA->id]);
        $storeB = PharmacyStore::create(['name' => 'Annex Pharmacy', 'branch_id' => $this->branchB->id]);
        $generic = DrugGeneric::create(['name' => 'Paracetamol']);
        $category = DrugCategory::create(['name' => 'Analgesics']);
        $this->drug = Drug::create([
            'name' => 'Paracetamol 500mg',
            'generic_id' => $generic->id,
            'drug_category_id' => $category->id,
            'threshold' => 10,
            'is_active' => true,
            'price' => 100,
        ]);

        DrugBatch::create([
            'drug_id' => $this->drug->id,
            'store_id' => $this->storeA->id,
            'branch_id' => $this->branchA->id,
            'batch_number' => 'LOW-1',
            'quantity' => 5,
            'expiry_date' => now()->addMonth(),
        ]);
        DrugBatch::create([
            'drug_id' => $this->drug->id,
            'store_id' => $this->storeA->id,
            'branch_id' => $this->branchA->id,
            'batch_number' => 'OLD-1',
            'quantity' => 3,
            'expiry_date' => now()->subMonth(),
        ]);
        DrugBatch::create([
            'drug_id' => $this->drug->id,
            'store_id' => $storeB->id,
            'branch_id' => $this->branchB->id,
            'batch_number' => 'OK-1',
            'quantity' => 50,
            'expiry_date' => now()->addYear(),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function filter(Branch $branch, array $params = []): ReportFilter
    {
        return ReportFilter::fromRequest(Request::create('/', 'GET', array_merge([
            'start_date' => today()->startOfMonth()->toDateString(),
            'end_date' => today()->endOfMonth()->toDateString(),
            'branch_id' => $branch->id,
        ], $params)));
    }

    private function seedRequests(Branch $branch): void
    {
        $patient = Patient::factory()->create(['branch_id' => $branch->id]);

        LabRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'test_id' => $this->labTest->id,
            'user_id' => $this->branchUser->id,
            'status' => 'Completed',
            'priority' => 'Routine',
            'request_ref' => 'LAB-'.$branch->id,
        ]);
        LabRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'test_id' => $this->labTest->id,
            'user_id' => $this->branchUser->id,
            'status' => 'Pending',
            'priority' => 'Urgent',
            'request_ref' => 'LAB-P-'.$branch->id,
        ]);
        RadiologyRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'radiology_test_id' => $this->radiologyTest->id,
            'user_id' => $this->branchUser->id,
            'status' => 'Completed',
            'priority' => 'Routine',
            'request_ref' => 'RAD-'.$branch->id,
        ]);
        RadiologyRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'radiology_test_id' => $this->radiologyTest->id,
            'user_id' => $this->branchUser->id,
            'status' => 'Pending',
            'priority' => 'Urgent',
            'request_ref' => 'RAD-P-'.$branch->id,
        ]);
        DrugRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'generic_id' => $this->drug->generic_id,
            'drug_id' => $this->drug->id,
            'store_id' => $branch->is($this->branchA) ? $this->storeA->id : null,
            'quantity' => 2,
            'fulfilled_quantity' => 1,
            'status' => 'pending',
            'user_id' => $this->branchUser->id,
        ]);
        DrugRequest::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'generic_id' => $this->drug->generic_id,
            'drug_id' => $this->drug->id,
            'store_id' => $branch->is($this->branchA) ? $this->storeA->id : null,
            'quantity' => 3,
            'status' => 'done',
            'user_id' => $this->branchUser->id,
        ]);
    }

    public function test_laboratory_detail_table_reconciles_with_summary_and_is_branch_scoped(): void
    {
        $this->seedRequests($this->branchA);
        $this->seedRequests($this->branchB);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);
        $lab = $registry->get('laboratory');

        $base = ReportFilter::fromRequest(Request::create('/', 'GET'));
        $data = $lab->run($base);
        $this->assertSame(2, $data['total_requests']);
        $this->assertSame(2, $data['rows']->total());
        $this->assertSame(1, $data['completed_requests']);
        $this->assertSame(1, $data['pending_requests']);
        $this->assertSame(2, (int) $data['requests_by_test']->first()->count);

        $pending = $lab->run($this->filter($this->branchA, ['status' => 'Pending']));
        $this->assertSame(1, $pending['total_requests']);
        $this->assertSame(1, $pending['rows']->total());
        $this->assertSame(1, $pending['pending_requests']);

        $byTest = $lab->run($this->filter($this->branchA, ['test_id' => $this->labTest->id]));
        $this->assertSame(2, $byTest['total_requests']);

        $this->actingAs($this->superAdmin);
        $superData = $lab->run($this->filter($this->branchB));
        $this->assertSame(2, $superData['total_requests']);
    }

    public function test_radiology_detail_table_reconciles_with_summary_and_honours_filters(): void
    {
        $this->seedRequests($this->branchA);
        $this->seedRequests($this->branchB);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);
        $radiology = $registry->get('radiology');

        $data = $radiology->run(ReportFilter::fromRequest(Request::create('/', 'GET')));
        $this->assertSame(2, $data['total_requests']);
        $this->assertSame(2, $data['rows']->total());
        $this->assertSame(1, $data['completed_requests']);
        $this->assertSame(1, $data['pending_requests']);

        $filtered = $radiology->run($this->filter($this->branchA, ['category' => $this->radiologyCategory->id, 'priority' => 'Urgent']));
        $this->assertSame(1, $filtered['total_requests']);
        $this->assertSame(1, $filtered['rows']->total());
    }

    public function test_pharmacy_requests_and_inventory_tables_are_branch_scoped(): void
    {
        $this->seedRequests($this->branchA);
        $this->seedRequests($this->branchB);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);
        $data = $registry->get('pharmacy')->run(ReportFilter::fromRequest(Request::create('/', 'GET')));

        $this->assertSame(2, $data['total_requests']);
        $this->assertSame(2, $data['rows']->total());
        $this->assertSame(1, $data['pending_requests']);
        $this->assertSame(1, $data['done_requests']);
        $this->assertSame(5, (int) $data['total_quantity']);

        $pending = $registry->get('pharmacy')->run($this->filter($this->branchA, ['status' => 'pending']));
        $this->assertSame(1, $pending['total_requests']);
        $this->assertSame(1, $pending['rows']->total());
        $this->assertSame(2, (int) $pending['total_quantity']);

        $this->assertSame(2, $registry->get('pharmacy')->run($this->filter($this->branchA, ['store_id' => $this->storeA->id]))['total_requests']);
        $this->assertSame(1, $registry->get('pharmacy.low_stock')->run($this->filter($this->branchA))->total());
        $this->assertSame(1, $registry->get('pharmacy.expired')->run($this->filter($this->branchA))->total());
        $this->assertSame(2, $registry->get('pharmacy.stock')->run($this->filter($this->branchA))->total());
        $this->assertSame(2, $registry->get('pharmacy.stock')->run($this->filter($this->branchA, ['store_id' => $this->storeA->id]))->total());
    }

    public function test_super_admin_sees_all_branches_unless_one_is_selected(): void
    {
        $this->seedRequests($this->branchA);
        $this->seedRequests($this->branchB);

        $this->actingAs($this->superAdmin);
        $registry = app(ReportRegistry::class);

        $all = ReportFilter::fromRequest(Request::create('/', 'GET'));
        $this->assertSame(4, $registry->get('laboratory')->run($all)['total_requests']);
        $this->assertSame(3, $registry->get('pharmacy.stock')->run($all)->total());

        $onlyA = $this->filter($this->branchA);
        $this->assertSame(2, $registry->get('radiology')->run($onlyA)['total_requests']);
        $this->assertSame(2, $registry->get('pharmacy.low_stock')->run($onlyA)->total() + $registry->get('pharmacy.expired')->run($onlyA)->total());
    }

    public function test_departmental_exports_use_the_same_rows_as_the_pages(): void
    {
        $this->seedRequests($this->branchA);
        $this->seedRequests($this->branchB);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);

        foreach (['laboratory', 'radiology', 'pharmacy'] as $report) {
            $filter = ReportFilter::fromRequest(Request::create('/', 'GET'));
            $rows = $registry->exportRows($report, $filter);

            $response = $this->get(route('app.reports.export', ['report' => $report]));
            $response->assertOk();
            $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));
            $this->assertSame($registry->get($report)->run($filter)['rows']->total(), $rows->count());
            $this->assertSame(2, $rows->count());
        }

        $this->get(route('app.reports.export', ['report' => 'pharmacy.stock', 'store_id' => $this->storeA->id]))
            ->assertOk();
    }

    public function test_department_pages_render_detail_tables_without_cdn_chart_js(): void
    {
        $this->seedRequests($this->branchA);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        foreach (['laboratory', 'radiology', 'pharmacy'] as $page) {
            $response = $this->get(route('app.reports.'.$page))->assertOk();
            $response->assertDontSee('cdn.jsdelivr.net/npm/chart.js');
        }

        $this->get(route('app.reports.pharmacy', ['tab' => 'low_stock']))->assertOk()->assertSee('Low Stock');
        $this->get(route('app.reports.pharmacy', ['tab' => 'expired']))->assertOk()->assertSee('Expired');
        $this->get(route('app.reports.pharmacy', ['tab' => 'stock']))->assertOk()->assertSee('Stock by Store');
    }
}
