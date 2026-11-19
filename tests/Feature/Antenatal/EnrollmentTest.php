<?php

namespace Tests\Feature\Antenatal;

use App\Livewire\Patients\AntenatalProfile;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\AntenatalPackageItem;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use App\Services\AntenatalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create();
        session(['active_branch_id' => $this->branch->id]);
    }

    private function makePatient(?Branch $branch = null): Patient
    {
        return Patient::factory()->create([
            'branch_id' => ($branch ?? $this->branch)->id,
        ]);
    }

    private function makePackage(): AntenatalPackage
    {
        return AntenatalPackage::create([
            'name' => 'ANC Package ' . uniqid(),
            'price' => 5000,
            'status' => true,
        ]);
    }

    private function makeEnrollment(Patient $patient, array $overrides = []): AntenatalEnrollment
    {
        return AntenatalEnrollment::create(array_merge([
            'patient_id' => $patient->id,
            'user_id' => $patient->user_id,
            'antenatal_package_id' => $this->makePackage()->id,
            'start_date' => now()->toDateString(),
            'is_active' => true,
            'branch_id' => $this->branch->id,
        ], $overrides));
    }

    public function test_enrollment_via_livewire_uses_patient_id_and_unique_reference(): void
    {
        User::factory()->count(3)->create();
        $staff = User::factory()->create();
        $this->actingAs($staff);

        $patient = $this->makePatient();
        $package = $this->makePackage();

        Livewire::test(AntenatalProfile::class, ['patientId' => $patient->id])
            ->set('selectedPackageId', $package->id)
            ->set('lmp', '2026-01-01')
            ->set('gravida', 2)
            ->set('parity', 1)
            ->call('enroll')
            ->assertHasNoErrors();

        $enrollment = AntenatalEnrollment::firstOrFail();
        $billing = Billing::firstOrFail();

        $this->assertSame($patient->id, $enrollment->patient_id);
        $this->assertSame($staff->id, $enrollment->user_id);
        $this->assertSame($staff->id, $enrollment->created_by_id);
        $this->assertMatchesRegularExpression('/^ANC-\d{8}-[A-Z0-9]{6}$/', $enrollment->enrollment_no);
        $this->assertSame($enrollment->enrollment_no, $enrollment->bill_ref);
        $this->assertSame($enrollment->bill_ref, $billing->bill_ref);
        $this->assertTrue($enrollment->patient->is($patient));
    }

    public function test_generated_enrollment_numbers_are_unique(): void
    {
        $numbers = collect(range(1, 50))
            ->map(fn () => AntenatalEnrollment::generateEnrollmentNo())
            ->all();

        $this->assertCount(50, array_unique($numbers));
    }

    public function test_patient_relations_use_patient_id_when_legacy_user_ids_differ(): void
    {
        // Push users.id ahead of patients.id so the two values cannot coincide.
        User::factory()->count(4)->create();
        $patient = $this->makePatient();
        $enrollment = $this->makeEnrollment($patient);

        $this->assertNotSame($patient->id, $enrollment->user_id);
        $this->assertTrue($enrollment->patient->is($patient));
        $this->assertTrue($patient->activeAntenatalEnrollment->is($enrollment));
    }

    public function test_branch_scope_isolates_enrollments(): void
    {
        $otherBranch = Branch::factory()->create();
        $patientA = $this->makePatient();
        $patientB = $this->makePatient($otherBranch);

        $this->makeEnrollment($patientA, ['branch_id' => $this->branch->id]);
        $this->makeEnrollment($patientB, ['branch_id' => $otherBranch->id]);

        $this->assertSame(1, AntenatalEnrollment::count());
        $this->assertSame($this->branch->id, AntenatalEnrollment::first()->branch_id);
        $this->assertNull($patientB->activeAntenatalEnrollment);
    }

    public function test_backfill_repairs_legacy_patient_ids_and_leaves_orphans_null(): void
    {
        $patient = $this->makePatient();
        $legacy = $this->makeEnrollment($patient, [
            'patient_id' => null,
            'user_id' => $patient->user_id,
        ]);
        $orphanUser = User::factory()->create();
        $orphan = $this->makeEnrollment($patient, [
            'patient_id' => null,
            'user_id' => $orphanUser->id,
        ]);

        $this->assertNull($legacy->fresh()->patient_id);
        $this->assertNull($orphan->fresh()->patient_id);

        $migration = require database_path('migrations/2026_11_19_000002_add_patient_identity_to_antenatal_enrollments_table.php');
        $migration->up();

        $this->assertSame($patient->id, $legacy->fresh()->patient_id);
        $this->assertNull($orphan->fresh()->patient_id);
    }

    public function test_complete_closes_episode_with_audit_fields(): void
    {
        $staff = User::factory()->create();
        $enrollment = $this->makeEnrollment($this->makePatient());

        $enrollment->complete($staff);

        $this->assertFalse($enrollment->is_active);
        $this->assertNotNull($enrollment->completed_at);
        $this->assertSame($staff->id, $enrollment->completed_by_id);
        $this->assertTrue($enrollment->completer->is($staff));
    }

    public function test_coverage_lookup_uses_patient_id_not_legacy_user_id(): void
    {
        $patientA = $this->makePatient();
        $patientB = $this->makePatient();
        $package = $this->makePackage();

        $category = LabCategory::create(['name' => 'ANC Labs ' . uniqid()]);
        $labTest = LabTest::create([
            'lab_category_id' => $category->id,
            'name' => 'FBC ' . uniqid(),
            'price' => 500,
        ]);

        AntenatalPackageItem::create([
            'antenatal_package_id' => $package->id,
            'itemable_id' => $labTest->id,
            'itemable_type' => LabTest::class,
            'limit' => 2,
        ]);

        $enrollment = $this->makeEnrollment($patientA, [
            'antenatal_package_id' => $package->id,
            'bill_ref' => 'ANC-TEST-0001',
        ]);

        Billing::create([
            'service' => 'Antenatal Package: ' . $package->name,
            'service_id' => $package->id,
            'user_id' => $patientA->id,
            'payer_id' => $patientA->id,
            'quantity' => 1,
            'amount' => $package->price,
            'status' => Billing::STATUS_PAID,
            'bill_ref' => $enrollment->bill_ref,
            'branch_id' => $this->branch->id,
        ]);

        $service = app(AntenatalService::class);

        $this->assertTrue($service->checkCoverage($patientA->id, 'laboratory', $labTest->id)['covered']);
        $this->assertNull($service->checkCoverage($patientB->id, 'laboratory', $labTest->id));
    }
}
