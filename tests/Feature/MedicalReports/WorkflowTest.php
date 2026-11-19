<?php

namespace Tests\Feature\MedicalReports;

use App\Livewire\MedicalReports\ReportDetail;
use App\Livewire\MedicalReports\RequestList;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\MedicalReportCatalog;
use App\Models\Patient;
use App\Models\PatientMedicalReport;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\MedicalReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISSIONS = [
        'read-medical-report', 'create-medical-report', 'update-medical-report',
        'approve-medical-report', 'cancel-medical-report',
        'read-settings', 'update-settings', 'delete-settings',
    ];

    private Branch $branch;
    private User $user;
    private User $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);

        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);

        $this->user = $this->makeUser(self::PERMISSIONS);
        $this->doctor = $this->makeUser(['read-medical-report', 'approve-medical-report']);

        $this->actingAs($this->user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @param array<int, string> $permissions */
    private function makeUser(array $permissions): User
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function catalog(array $overrides = []): MedicalReportCatalog
    {
        return MedicalReportCatalog::create(array_merge([
            'name' => 'Full Blood Count',
            'description' => 'Haematology panel',
            'price' => 25000,
            'active' => true,
            'branch_id' => $this->branch->id,
        ], $overrides));
    }

    private function report(array $overrides = []): PatientMedicalReport
    {
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        return app(MedicalReportService::class)->create(array_merge([
            'patient_id' => $patient->id,
            'report_id' => $this->catalog()->id,
        ], $overrides));
    }

    public function test_request_creates_a_bill_a_queue_line_and_a_notification(): void
    {
        Notification::fake();

        $report = $this->report();

        $this->assertSame(PatientMedicalReport::STATUS_PENDING, $report->status);
        $this->assertStringStartsWith('MED-', $report->bill_ref);

        $this->assertDatabaseHas('billings', [
            'patient_medical_report_id' => $report->id,
            'bill_ref' => $report->bill_ref,
            'amount' => 25000,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->assertDatabaseHas('queue_entries', [
            'service_type' => 'medical_report',
            'reference' => $report->bill_ref,
            'patient_id' => $report->patient_id,
        ]);

        Notification::assertSentTo($this->doctor, \App\Notifications\MedicalReportNotification::class);
    }

    public function test_findings_approval_and_print_complete_the_workflow(): void
    {
        $report = $this->report();

        $updated = app(MedicalReportService::class)->addFindings(
            $report,
            '<p>Haemoglobin is low.</p><script>alert("xss")</script>'
        );

        $this->assertSame(PatientMedicalReport::STATUS_UNAPPROVED, $updated->status);
        $this->assertStringNotContainsString('<script', $updated->note);
        $this->assertDatabaseHas('medical_report_notes', [
            'patient_medical_report_id' => $report->id,
            'type' => PatientMedicalReport::NOTE_FINDINGS,
        ]);

        $approved = app(MedicalReportService::class)->approve($updated);

        $this->assertSame(PatientMedicalReport::STATUS_APPROVED, $approved->status);
        $this->assertSame($this->user->id, $approved->approved_by_id);
        $this->assertNotNull($approved->approved_at);

        $this->get(route('app.medical-reports.print', $report))->assertOk()
            ->assertSee('Medical Report')
            ->assertSee('Haemoglobin is low.', false);
    }

    public function test_cancelling_a_report_voids_its_bill_and_closes_the_queue_line(): void
    {
        $report = $this->report();

        $cancelled = app(MedicalReportService::class)->cancel($report);

        $this->assertSame(PatientMedicalReport::STATUS_CANCELLED, $cancelled->status);
        $this->assertSame($this->user->id, $cancelled->cancelled_by_id);

        $this->assertDatabaseHas('billings', [
            'patient_medical_report_id' => $report->id,
            'status' => Billing::STATUS_VOID,
        ]);

        $queue = QueueEntry::findOrFail($report->queue_entry_id);
        $this->assertSame('cancelled', $queue->status);
    }

    public function test_invalid_state_transitions_are_rejected(): void
    {
        $report = $this->report();
        $service = app(MedicalReportService::class);

        try {
            $service->approve($report);
            $this->fail('A pending report must not be approvable.');
        } catch (InvalidArgumentException) {
            $this->assertSame(PatientMedicalReport::STATUS_PENDING, $report->fresh()->status);
        }

        $service->addFindings($report, '<p>Findings</p>');
        $service->approve($report->fresh());

        try {
            $service->addFindings($report->fresh(), '<p>More findings</p>');
            $this->fail('Findings must not be editable after approval.');
        } catch (InvalidArgumentException) {
            $this->assertSame(PatientMedicalReport::STATUS_APPROVED, $report->fresh()->status);
        }

        try {
            $service->cancel($report->fresh());
            $this->fail('An approved report must not be cancellable.');
        } catch (InvalidArgumentException) {
            $this->assertSame(PatientMedicalReport::STATUS_APPROVED, $report->fresh()->status);
        }
    }

    public function test_cross_branch_patients_and_catalogs_are_rejected(): void
    {
        $otherBranch = Branch::factory()->create(['is_active' => true]);
        $patient = Patient::factory()->create(['branch_id' => $otherBranch->id]);
        $catalog = $this->catalog(['branch_id' => $otherBranch->id, 'name' => 'Cross-branch panel']);
        $service = app(MedicalReportService::class);

        try {
            $service->create(['patient_id' => $patient->id, 'report_id' => $this->catalog()->id]);
            $this->fail('A patient from another branch must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('different branch', $exception->getMessage());
        }

        try {
            $service->create([
                'patient_id' => Patient::factory()->create(['branch_id' => $this->branch->id])->id,
                'report_id' => $catalog->id,
            ]);
            $this->fail('A catalog entry from another branch must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('different branch', $exception->getMessage());
        }
    }

    public function test_medical_report_pages_require_the_read_permission(): void
    {
        $user = $this->makeUser([]);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $report = PatientMedicalReport::withoutGlobalScopes()->create([
            'patient_id' => Patient::factory()->create(['branch_id' => $this->branch->id])->id,
            'report_id' => $this->catalog()->id,
            'status' => PatientMedicalReport::STATUS_PENDING,
            'bill_ref' => 'MED-TEST-1',
            'branch_id' => $this->branch->id,
        ]);

        $this->get(route('app.medical-reports.index'))->assertForbidden();
        $this->get(route('app.medical-reports.settings'))->assertForbidden();
        $this->get(route('app.medical-reports.show', $report))->assertForbidden();
        $this->get(route('app.medical-reports.print', $report))->assertForbidden();
    }

    public function test_settings_page_is_also_gated_by_read_settings(): void
    {
        $user = $this->makeUser(['read-medical-report']);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get(route('app.medical-reports.index'))->assertOk();
        $this->get(route('app.medical-reports.settings'))->assertForbidden();
    }

    public function test_livewire_actions_enforce_their_own_permissions(): void
    {
        $user = $this->makeUser(['read-medical-report']);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Livewire::test(RequestList::class)->call('openNewForm')->assertForbidden();
        Livewire::test(RequestList::class)->call('approve', 1)->assertForbidden();
        Livewire::test(RequestList::class)->call('cancel', 1)->assertForbidden();
    }

    public function test_livewire_workflow_request_findings_and_approve(): void
    {
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $catalog = $this->catalog();

        Livewire::test(RequestList::class)
            ->set('newPatientId', $patient->id)
            ->set('newReportId', $catalog->id)
            ->call('submitRequest')
            ->assertHasNoErrors();

        $report = PatientMedicalReport::firstOrFail();

        Livewire::test(ReportDetail::class, ['report' => $report])
            ->set('noteType', PatientMedicalReport::NOTE_FINDINGS)
            ->set('note', '<p>Report is complete.</p>')
            ->call('addNote')
            ->assertHasNoErrors()
            ->call('approve');

        $this->assertSame(PatientMedicalReport::STATUS_APPROVED, $report->fresh()->status);
    }
}
