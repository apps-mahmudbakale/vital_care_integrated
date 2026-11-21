<?php

namespace Tests\Feature\Antenatal;

use App\Livewire\Antenatal\VisitWizard;
use App\Livewire\Settings\Antenatal\AntenatalPackageManager;
use App\Livewire\Settings\Antenatal\AntenatalServicePointManager;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\BranchSettings;
use App\Models\Clinic;
use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\DrugRequest;
use App\Models\HmoPlan;
use App\Models\LabCategory;
use App\Models\LabRequest;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Models\User;
use App\Services\AntenatalServicePointService;
use App\Services\AntenatalPackageTariffService;
use App\Services\AntenatalReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ([
            'read-antenatal', 'create-antenatal', 'update-antenatal', 'delete-antenatal',
            'read-settings', 'update-settings',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);

        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);
    }

    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function package(float $price = 5000): AntenatalPackage
    {
        return AntenatalPackage::create([
            'name' => 'ANC Package ' . uniqid(),
            'price' => $price,
            'status' => true,
        ]);
    }

    public function test_tariff_sync_creates_service_item_and_self_pay_cost(): void
    {
        $this->userWith(['read-settings', 'update-settings']);
        $package = $this->package(5500);
        $tariffs = app(AntenatalPackageTariffService::class);

        $this->assertFalse($tariffs->packageStatus($package)['synced']);

        $tariffs->syncPackage($package);
        $status = $tariffs->packageStatus($package);

        $this->assertTrue($status['synced']);
        $this->assertEquals('Tariff synced', $status['label']);
        $this->assertDatabaseHas('service_items', [
            'serviceable_type' => $package->getMorphClass(),
            'serviceable_id' => $package->id,
            'category' => 'antenatal',
        ]);
        $serviceItem = ServiceItem::where('serviceable_type', $package->getMorphClass())
            ->where('serviceable_id', $package->id)->firstOrFail();
        $this->assertDatabaseHas('service_item_costs', [
            'service_item_id' => $serviceItem->id,
            'price' => 5500,
        ]);
    }

    public function test_package_manager_persists_and_reports_tariff_status(): void
    {
        $this->userWith(['read-settings', 'update-settings']);

        Livewire::test(AntenatalPackageManager::class)
            ->set('name', 'Standard ANC')
            ->set('price', 4200)
            ->call('save')
            ->assertDispatched('hide-package-modal');

        $package = AntenatalPackage::where('name', 'Standard ANC')->firstOrFail();
        $this->assertTrue(app(AntenatalPackageTariffService::class)->packageStatus($package)['synced']);

        Livewire::test(AntenatalPackageManager::class)
            ->set('search', 'Standard ANC')
            ->call('toggleStatus', $package->id);

        $this->assertFalse($package->fresh()->status);
    }

    public function test_service_points_resolve_defaults_and_reject_invalid_keys(): void
    {
        $this->userWith(['read-settings', 'update-settings']);
        $clinic = Clinic::create(['name' => 'ANC Clinic']);

        $service = app(AntenatalServicePointService::class);
        $validKey = 'clinic:' . $clinic->id;

        $this->assertTrue($service->isValid($validKey));
        $this->assertEquals('Clinic: ANC Clinic', $service->label($validKey));
        $this->assertFalse($service->isValid('clinic:99999'));
        $this->assertFalse($service->isValid('branch:not-a-number'));

        Livewire::test(AntenatalServicePointManager::class)
            ->set('laboratory', 'branch:' . $this->branch->id)
            ->set('radiology', $validKey)
            ->call('save')
            ->assertDispatched('notify');

        $points = BranchSettings::where('branch_id', $this->branch->id)->firstOrFail()->antenatal_service_points;
        $this->assertEquals('branch:' . $this->branch->id, $points['laboratory']);
        $this->assertEquals($validKey, $points['radiology']);
        $this->assertNull($points['pharmacy']);

        $this->assertEquals('branch:' . $this->branch->id, $service->valueFor($this->branch->id, 'laboratory'));
    }

    public function test_audit_columns_exist_and_model_events_record_actors(): void
    {
        $user = $this->userWith(['read-antenatal']);

        foreach (['antenatal_enrollments', 'antenatal_visits', 'antenatal_notes',
                  'antenatal_packages', 'antenatal_package_items', 'antenatal_package_usages'] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'created_by_id'), $table);
            $this->assertTrue(Schema::hasColumn($table, 'updated_by_id'), $table);
        }
        $this->assertTrue(Schema::hasColumn('antenatal_visits', 'fulfilment_locations'));
        $this->assertTrue(Schema::hasColumn('branch_settings', 'antenatal_service_points'));

        $package = $this->package();
        $this->assertEquals($user->id, $package->created_by_id);
        $this->assertEquals($user->id, $package->updated_by_id);

        $package->update(['name' => 'Renamed ANC']);
        $this->assertEquals($user->id, $package->fresh()->updated_by_id);
    }

    public function test_register_rows_reflect_bill_payment_state(): void
    {
        $this->userWith(['read-antenatal']);
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $package = $this->package();

        $enrollment = AntenatalEnrollment::create([
            'patient_id' => $patient->id,
            'user_id' => $patient->user_id,
            'antenatal_package_id' => $package->id,
            'branch_id' => $this->branch->id,
            'bill_ref' => 'ANC-RECON-1',
            'start_date' => now()->subWeeks(10),
            'lmp' => now()->subWeeks(14),
        ]);

        Billing::factory()->forPatient($patient)->create([
            'service' => 'antenatal: ' . $package->name,
            'bill_ref' => 'ANC-RECON-1',
            'status' => Billing::STATUS_PAID,
        ]);

        $rows = app(AntenatalReportService::class)->registerRows();
        $row = $rows->firstWhere('id', $enrollment->id);

        $this->assertNotNull($row);
        $this->assertEquals('Paid', $row['payment_state']);
        $this->assertEquals($package->name, $row['package']);
        $this->assertNotNull($row['edd']);
    }

    public function test_visit_rows_and_reconciliation_include_orders_and_charges(): void
    {
        $user = $this->userWith(['read-antenatal']);
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $package = $this->package();

        $enrollment = AntenatalEnrollment::create([
            'patient_id' => $patient->id,
            'user_id' => $patient->user_id,
            'antenatal_package_id' => $package->id,
            'branch_id' => $this->branch->id,
            'bill_ref' => 'ANC-RECON-2',
            'start_date' => now(),
        ]);
        $visit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'branch_id' => $this->branch->id,
        ]);

        $labTest = LabTest::create([
            'lab_category_id' => LabCategory::create(['name' => 'ANC Labs ' . uniqid()])->id,
            'name' => 'FBC ' . uniqid(),
            'price' => 500,
        ]);
        LabRequest::create([
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'test_id' => $labTest->id,
            'priority' => 'routine',
            'status' => 'pending',
            'request_ref' => 'REQ-1',
            'antenatal_enrollment_id' => $enrollment->id,
            'antenatal_visit_id' => $visit->id,
            'branch_id' => $this->branch->id,
        ]);
        $drug = Drug::create([
            'drug_category_id' => DrugCategory::create(['name' => 'ANC Drugs ' . uniqid()])->id,
            'name' => 'Folic Acid ' . uniqid(),
            'price' => 200,
            'threshold' => 10,
            'is_active' => true,
        ]);
        DrugRequest::create([
            'patient_id' => $patient->id,
            'user_id' => $user->id,
            'drug_id' => $drug->id,
            'quantity' => 1,
            'bill_ref' => 'REQ-DRUG-1',
            'antenatal_enrollment_id' => $enrollment->id,
            'antenatal_visit_id' => $visit->id,
            'branch_id' => $this->branch->id,
        ]);
        Billing::factory()->forPatient($patient)->create([
            'service' => 'antenatal: ' . $package->name,
            'bill_ref' => 'ANC-RECON-2',
            'status' => Billing::STATUS_UNPAID,
        ]);

        $row = app(AntenatalReportService::class)->visitRows()
            ->firstWhere('id', $visit->id);
        $this->assertNotNull($row);
        $this->assertStringContainsString('LAB: ' . $labTest->name, $row['investigations']);

        $recon = app(AntenatalReportService::class)->reconciliation($enrollment);
        $this->assertFalse($recon['package_paid']);
        $this->assertCount(1, $recon['package_charges']);
        $this->assertCount(2, $recon['orders']);
    }

    public function test_report_pages_exports_and_print_render(): void
    {
        $this->userWith(['read-antenatal']);
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $enrollment = AntenatalEnrollment::factory()->create([
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
        ]);
        $visit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->get(route('app.antenatal.reports.register'))->assertOk()->assertSee('ANC Register');
        $this->get(route('app.antenatal.reports.visits'))->assertOk()->assertSee('Visit Summary');
        $this->get(route('app.antenatal.reports.reconcile', $enrollment))->assertOk()->assertSee('Reconciliation');
        $this->get(route('app.antenatal.reports.print-visit', $visit))->assertOk()->assertSee('Antenatal Visit Summary');

        $csv = $this->get(route('app.antenatal.reports.export-register'));
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Enrollment No', $csv->streamedContent());

        $xlsx = $this->get(route('app.antenatal.reports.export-visits'));
        $xlsx->assertOk()->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
    }

    public function test_wizard_accepts_composite_service_points_and_persists_them(): void
    {
        $this->userWith(['read-antenatal', 'create-antenatal']);

        $enrollment = AntenatalEnrollment::factory()->create([
            'branch_id' => $this->branch->id,
            'bill_ref' => 'ANC-SERVICE-POINT',
        ]);
        $locationKey = 'branch:' . $this->branch->id;

        Livewire::test(VisitWizard::class, ['enrollment' => $enrollment])
            ->set('weight_kg', 65)
            ->set('systolic', 120)
            ->set('diastolic', 80)
            ->set('complaint', 'Routine review')
            ->set('lab_location_id', $locationKey)
            ->call('saveAndComplete')
            ->assertHasNoErrors();

        $visit = $enrollment->visits()->firstOrFail();
        $this->assertEquals($locationKey, $visit->fulfilment_locations['laboratory']);
    }

    public function test_report_routes_deny_users_without_permission(): void
    {
        $this->userWith([]);
        $enrollment = AntenatalEnrollment::factory()->create(['branch_id' => $this->branch->id]);
        $visit = AntenatalVisit::factory()->create(['antenatal_enrollment_id' => $enrollment->id]);

        $this->get(route('app.antenatal.reports.register'))->assertForbidden();
        $this->get(route('app.antenatal.reports.visits'))->assertForbidden();
        $this->get(route('app.antenatal.reports.export-register'))->assertForbidden();
        $this->get(route('app.antenatal.reports.export-visits'))->assertForbidden();
        $this->get(route('app.antenatal.reports.reconcile', $enrollment))->assertForbidden();
        $this->get(route('app.antenatal.reports.print-visit', $visit))->assertForbidden();
    }
}
