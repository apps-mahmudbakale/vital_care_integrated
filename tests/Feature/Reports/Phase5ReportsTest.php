<?php

namespace Tests\Feature\Reports;

use App\Exports\Reports\ReportExport;
use App\Http\Controllers\ReportController;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\AntenatalVisit;
use App\Models\Branch;
use App\Models\DentalProcedure;
use App\Models\DentalProcedurePerformed;
use App\Models\DentalRecord;
use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\OphthalmologyProcedure;
use App\Models\OphthalmologyProcedurePerformed;
use App\Models\OphthalmologyRecord;
use App\Models\Patient;
use App\Models\User;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class Phase5ReportsTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = [
        'radiologists',
        'dental', 'dental.procedures',
        'ophthalmology', 'ophthalmology.procedures',
        'antenatal', 'antenatal.visits',
        'dialysis', 'dialysis.utilisation',
    ];

    private Branch $branchA;
    private Branch $branchB;
    private User $branchUser;
    private User $superAdmin;
    private DentalProcedure $dentalProcedure;
    private OphthalmologyProcedure $eyeProcedure;
    private AntenatalPackage $package;
    private DialysisStation $station;
    private DialysisMachine $machine;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = ['read-report', 'read-dental', 'read-ophthalmology', 'read-antenatal', 'read-dialysis'];
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $this->branchA = Branch::factory()->create(['is_active' => true]);
        $this->branchB = Branch::factory()->create(['is_active' => true]);

        $this->branchUser = User::factory()->create();
        $this->branchUser->branches()->attach($this->branchA);
        $this->branchUser->givePermissionTo($permissions);

        $superRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->branches()->attach([$this->branchA->id, $this->branchB->id]);
        $this->superAdmin->givePermissionTo($permissions);
        $this->superAdmin->assignRole($superRole);

        $this->dentalProcedure = DentalProcedure::create(['name' => 'Extraction', 'price' => 5000, 'is_active' => true]);
        $this->eyeProcedure = OphthalmologyProcedure::create(['name' => 'Cataract Surgery', 'price' => 25000, 'is_active' => true]);
        $this->package = AntenatalPackage::factory()->create(['name' => 'Standard ANC']);
        $this->station = DialysisStation::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Station A', 'code' => 'A']);
        $this->machine = DialysisMachine::factory()->create(['branch_id' => $this->branchA->id, 'serial_no' => 'DIAL-001']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function filter(array $params = []): ReportFilter
    {
        return ReportFilter::fromRequest(Request::create('/', 'GET', array_merge([
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
        ], $params)));
    }

    private function seedSpecialtyData(Branch $branch, string $date): void
    {
        $clinician = User::factory()->create();
        $patient = Patient::factory()->create(['branch_id' => $branch->id]);

        $dental = DentalRecord::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'user_id' => $clinician->id,
            'visit_date' => $date,
            'diagnosis' => 'Dental caries',
            'treatment_plan' => 'Filling',
        ]);
        DentalProcedurePerformed::create([
            'dental_record_id' => $dental->id,
            'procedure_id' => $this->dentalProcedure->id,
            'tooth_number' => '11',
            'status' => 'completed',
        ]);

        $eye = OphthalmologyRecord::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'user_id' => $clinician->id,
            'visit_date' => $date,
            'diagnosis' => 'Cataract',
            'treatment_plan' => 'Surgery',
        ]);
        OphthalmologyProcedurePerformed::create([
            'ophthalmology_record_id' => $eye->id,
            'procedure_id' => $this->eyeProcedure->id,
            'status' => 'completed',
        ]);

        $enrollment = AntenatalEnrollment::factory()->create([
            'branch_id' => $branch->id,
            'antenatal_package_id' => $this->package->id,
            'start_date' => $date,
            'is_active' => true,
        ]);
        AntenatalVisit::factory()->create([
            'branch_id' => $branch->id,
            'antenatal_enrollment_id' => $enrollment->id,
            'visit_date' => $date.' 10:00:00',
            'status' => AntenatalVisit::STATUS_COMPLETED,
        ]);

        DialysisSession::factory()->create([
            'branch_id' => $branch->id,
            'scheduled_at' => $date.' 08:00:00',
            'status' => DialysisSession::STATUS_COMPLETED,
            'outcome' => DialysisSession::OUTCOME_SUCCESS,
            'station_id' => $branch->is($this->branchA) ? $this->station->id : null,
            'machine_id' => $branch->is($this->branchA) ? $this->machine->id : null,
            'started_at' => $date.' 08:00:00',
            'ended_at' => $date.' 12:00:00',
        ]);
    }

    public function test_phase_five_registry_keys_are_registered(): void
    {
        $registry = app(ReportRegistry::class);

        foreach (self::KEYS as $key) {
            $this->assertTrue($registry->has($key), $key.' is registered');
        }
    }

    public function test_specialty_pages_render_for_authorized_users(): void
    {
        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        foreach (['dental', 'ophthalmology', 'antenatal', 'dialysis'] as $page) {
            $this->get(route('app.reports.'.$page))->assertOk();
        }

        $this->get(route('app.reports.antenatal', ['tab' => 'visits']))->assertOk();
        $this->get(route('app.reports.dialysis', ['tab' => 'utilisation']))->assertOk();
    }

    public function test_reports_are_scoped_to_branch_and_full_day_date_bounds(): void
    {
        $inRange = today()->toDateString();
        $outOfRange = today()->subMonth()->toDateString();
        $this->seedSpecialtyData($this->branchA, $inRange);
        $this->seedSpecialtyData($this->branchA, $outOfRange);
        $this->seedSpecialtyData($this->branchB, $inRange);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);
        $registry = app(ReportRegistry::class);

        $this->assertSame(1, $registry->get('dental')->run($this->filter())['total_records']);
        $this->assertSame(1, $registry->get('ophthalmology')->run($this->filter())['total_records']);
        $this->assertSame(1, $registry->get('antenatal')->run($this->filter())['total_enrollments']);
        $this->assertSame(1, $registry->get('dialysis')->run($this->filter())['sessions']);
        $this->assertSame(4.0, (float) $registry->get('dialysis')->run($this->filter())['hours']);

        $this->actingAs($this->superAdmin);
        session(['active_branch_id' => $this->branchA->id]);

        $this->assertSame(2, $registry->get('dental')->run($this->filter())['total_records']);
        $this->assertSame(1, $registry->get('dental')->run($this->filter(['branch_id' => $this->branchB->id]))['total_records']);
    }

    public function test_module_filters_and_status_all_are_applied(): void
    {
        $date = today()->toDateString();
        $this->seedSpecialtyData($this->branchA, $date);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);
        $registry = app(ReportRegistry::class);

        $procedures = $registry->get('dental.procedures')->run($this->filter([
            'procedure_id' => $this->dentalProcedure->id,
            'status' => 'completed',
        ]));
        $this->assertSame(1, $procedures->total());

        $noMatch = $registry->get('dental.procedures')->run($this->filter([
            'procedure_id' => $this->dentalProcedure->id,
            'status' => 'cancelled',
        ]));
        $this->assertSame(0, $noMatch->total());

        $this->assertSame(1, $registry->get('antenatal')->run($this->filter(['status' => 'all']))['total_enrollments']);
        $this->assertSame(0, $registry->get('antenatal')->run($this->filter(['status' => '0']))['total_enrollments']);
        $this->assertSame(1, $registry->get('antenatal.visits')->run($this->filter(['status' => 'all']))->total());

        $this->assertSame(1, $registry->get('dialysis')->run($this->filter([
            'station_id' => $this->station->id,
            'machine_id' => $this->machine->id,
            'status' => 'completed',
        ]))['sessions']);
        $this->assertSame(0, $registry->get('dialysis')->run($this->filter(['status' => 'cancelled']))['sessions']);
    }

    public function test_radiologists_page_uses_shared_charts_without_cdn_chart_js(): void
    {
        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $response = $this->get(route('app.reports.radiologists'));

        $response->assertOk()
            ->assertSee('Radiologist Performance')
            ->assertSee('Earnings Detail');
        $this->assertStringNotContainsStringIgnoringCase('chart.js', $response->getContent());
        $this->assertStringNotContainsString('<canvas', $response->getContent());
    }

    public function test_phase_five_exports_reuse_registry_rows_and_phase_five_headings(): void
    {
        $date = today()->toDateString();
        $this->seedSpecialtyData($this->branchA, $date);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        foreach (self::KEYS as $key) {
            $response = $this->get(route('app.reports.export', array_merge(['report' => $key], $this->filter()->filters)));
            $response->assertOk();
            $this->assertStringContainsString(\Illuminate\Support\Str::slug($key), $response->headers->get('content-disposition'));
        }

        $filter = $this->filter();
        $rows = app(ReportRegistry::class)->exportRows('dental', $filter);
        $method = new ReflectionMethod(ReportController::class, 'detailColumns');
        $method->setAccessible(true);
        $columns = $method->invoke(app(ReportController::class), 'dental');
        $export = new ReportExport($rows, $columns, 'dental');

        $this->assertContains('Visit Date', $export->headings());
        $this->assertContains('Patient', $export->headings());
        $this->assertSame($date, $export->map($rows->first())[0]);
    }
}
