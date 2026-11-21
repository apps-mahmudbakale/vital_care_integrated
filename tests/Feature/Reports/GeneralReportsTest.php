<?php

namespace Tests\Feature\Reports;

use App\Models\Admission;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Clinic;
use App\Models\Diagnosis;
use App\Models\HmoPlan;
use App\Models\ICD10;
use App\Models\OnlineConsultation;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use App\Models\VitalReference;
use App\Models\VitalReading;
use App\Models\Ward;
use App\Services\Reports\ReportRegistry;
use App\Support\Reports\ReportFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GeneralReportsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branchA;
    private Branch $branchB;
    private User $branchUser;
    private User $superAdmin;
    private Clinic $clinic;
    private Specialty $specialty;
    private Ward $ward;
    private ICD10 $diagnosisCode;
    private VitalReference $vital;
    private HmoPlan $plan;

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

        $this->clinic = Clinic::create(['name' => 'General Clinic']);
        $this->specialty = Specialty::create(['name' => 'Internal Medicine']);
        $this->ward = Ward::create(['name' => 'Male Ward']);
        $this->diagnosisCode = ICD10::create(['name' => 'Hypertension', 'number' => 'I10']);
        $this->vital = VitalReference::create([
            'name' => 'Systolic BP',
            'min_value' => 60,
            'max_value' => 100,
            'unit' => 'mmHg',
        ]);
        $this->plan = HmoPlan::factory()->create(['name' => 'Staff Plan']);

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

    private function seedBranch(Branch $branch, string $gender, string $vitalValue): Patient
    {
        $user = User::factory()->create(['firstname' => 'Test', 'lastname' => 'Patient']);
        $patient = Patient::factory()->create([
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'gender' => $gender,
            'hmo_plan_id' => $this->plan->id,
        ]);

        $checkIn = CheckIn::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'check_in_date' => today(),
            'clinic_id' => $this->clinic->id,
            'specialty_id' => $this->specialty->id,
            'status' => 'completed',
        ]);

        Diagnosis::create([
            'patient_id' => $patient->id,
            'check_in_id' => $checkIn->id,
            'icd_10_id' => $this->diagnosisCode->id,
            'user_id' => $this->branchUser->id,
            'status' => 'confirmed',
        ]);

        VitalReading::create([
            'patient_id' => $patient->id,
            'check_in_id' => $checkIn->id,
            'vital_reference_id' => $this->vital->id,
            'user_id' => $this->branchUser->id,
            'value' => $vitalValue,
        ]);

        Admission::create([
            'patient_id' => $patient->id,
            'branch_id' => $branch->id,
            'ward_id' => $this->ward->id,
            'status' => 'admitted',
            'outcome' => 'recovered',
            'admitted_at' => now(),
        ]);

        OnlineConsultation::create([
            'patient_id' => $patient->id,
            'doctor_id' => $this->branchUser->id,
            'specialty_id' => $this->specialty->id,
            'consultation_type' => 'scheduled',
            'subject' => 'Review',
            'description' => 'Routine follow-up',
            'status' => 'completed',
            'scheduled_at' => now(),
        ]);

        return $patient;
    }

    public function test_all_six_detail_tabs_match_the_seeded_branch_counts(): void
    {
        $patientA = $this->seedBranch($this->branchA, 'Male', '120');
        $this->seedBranch($this->branchB, 'Female', '80');

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $filter = ReportFilter::fromRequest(Request::create('/', 'GET', [
            'start_date' => today()->startOfMonth()->toDateString(),
            'end_date' => today()->endOfMonth()->toDateString(),
        ]));
        $registry = app(ReportRegistry::class);

        foreach (['general.visits', 'general.registrations', 'general.diagnoses', 'general.vitals', 'general.admissions', 'general.consultations'] as $key) {
            $this->assertSame(1, $registry->get($key)->run($filter)->total(), $key.' should be branch scoped');
        }

        $this->assertSame(1, (int) $registry->get('general')->run($filter)['total_check_ins']);
        $this->assertContains($patientA->hospital_no, [
            $registry->get('general.visits')->run($filter)->first()->hospital_no,
            $registry->get('general.registrations')->run($filter)->first()->hospital_no,
        ]);
    }

    public function test_super_admin_branch_selection_limits_every_detail_tab(): void
    {
        $this->seedBranch($this->branchA, 'Male', '120');
        $this->seedBranch($this->branchB, 'Female', '80');

        $this->actingAs($this->superAdmin);
        $registry = app(ReportRegistry::class);

        $all = ReportFilter::fromRequest(Request::create('/', 'GET'));
        foreach (['general.visits', 'general.registrations', 'general.diagnoses', 'general.vitals', 'general.admissions', 'general.consultations'] as $key) {
            $this->assertSame(2, $registry->get($key)->run($all)->total(), $key.' should include both branches');
        }

        $onlyB = $this->filter($this->branchB);
        foreach (['general.visits', 'general.registrations', 'general.diagnoses', 'general.vitals', 'general.admissions', 'general.consultations'] as $key) {
            $this->assertSame(1, $registry->get($key)->run($onlyB)->total(), $key.' should honour branch_id');
        }
    }

    public function test_gender_ward_status_and_abnormal_filters_narrow_detail_rows(): void
    {
        $this->seedBranch($this->branchA, 'Male', '120');
        $this->seedBranch($this->branchB, 'Female', '80');
        // A second, normal reading in the active branch.
        $male = Patient::where('branch_id', $this->branchA->id)->firstOrFail();
        VitalReading::create([
            'patient_id' => $male->id,
            'vital_reference_id' => $this->vital->id,
            'user_id' => $this->branchUser->id,
            'value' => '80',
        ]);

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        $registry = app(ReportRegistry::class);
        $base = ReportFilter::fromRequest(Request::create('/', 'GET'));

        $this->assertSame(2, $registry->get('general.vitals')->run($base)->total());
        $this->assertSame(1, $registry->get('general.vitals')->run($this->filter($this->branchA, ['abnormal' => '1']))->total());
        $this->assertSame(1, $registry->get('general.vitals')->run($this->filter($this->branchA, ['abnormal' => '0']))->total());
        $this->assertSame(1, $registry->get('general.registrations')->run($this->filter($this->branchA, ['gender' => 'Male']))->total());
        $this->assertSame(0, $registry->get('general.registrations')->run($this->filter($this->branchA, ['gender' => 'Female']))->total());
        $this->assertSame(1, $registry->get('general.admissions')->run($this->filter($this->branchA, ['ward_id' => $this->ward->id, 'outcome' => 'recovered']))->total());
        $this->assertSame(1, $registry->get('general.consultations')->run($this->filter($this->branchA, ['status' => 'completed']))->total());
        $this->assertSame(1, $registry->get('general.diagnoses')->run($this->filter($this->branchA, ['diagnosis_id' => $this->diagnosisCode->id]))->total());
    }

    public function test_every_general_tab_renders_for_an_authorised_user(): void
    {
        $this->seedBranch($this->branchA, 'Male', '120');

        $this->actingAs($this->branchUser);
        session(['active_branch_id' => $this->branchA->id]);

        foreach (['visits', 'registrations', 'diagnoses', 'vitals', 'admissions', 'consultations'] as $tab) {
            $response = $this->get(route('app.reports.general', ['tab' => $tab]));
            $response->assertOk()->assertSee(ucfirst($tab === 'visits' ? 'Visits' : $tab));
        }
    }

    public function test_general_detail_tabs_require_read_report_permission(): void
    {
        $this->seedBranch($this->branchA, 'Male', '120');

        $user = User::factory()->create();
        $user->branches()->attach($this->branchA);
        $this->actingAs($user);
        session(['active_branch_id' => $this->branchA->id]);

        $this->get(route('app.reports.general', ['tab' => 'admissions']))->assertForbidden();
    }
}
