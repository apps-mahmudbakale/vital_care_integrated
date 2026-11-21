<?php

namespace Tests\Feature\Dialysis;

use App\Livewire\Dialysis\DisinfectionLogs;
use App\Livewire\Dialysis\MalfunctionReports;
use App\Livewire\Settings\DialysisManager;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\DialysisDisinfectionType;
use App\Models\DialysisMachine;
use App\Models\DialysisMalfunctionReport;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MaintenanceAndReportsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis',
            'read-settings', 'update-settings',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);

        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch);
        foreach ([
            'read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis',
            'read-settings', 'update-settings',
        ] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($this->user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeSession(array $overrides = []): DialysisSession
    {
        return DialysisSession::factory()->create(array_merge([
            'branch_id' => $this->branch->id,
            'patient_id' => Patient::factory()->create(['branch_id' => $this->branch->id])->id,
        ], $overrides));
    }

    public function test_malfunction_reports_can_be_created_resolved_and_filtered(): void
    {
        Livewire::test(MalfunctionReports::class)
            ->set('title', 'Pressure alarm fault')
            ->set('severity', 'high')
            ->call('addReport')
            ->assertHasNoErrors();

        $report = DialysisMalfunctionReport::firstOrFail();
        $this->assertSame('open', $report->status);
        $this->assertSame($this->user->id, $report->user_id);

        Livewire::test(MalfunctionReports::class)
            ->call('openResolution', $report->id)
            ->set('resolutionDescription', 'Replaced the sensor')
            ->call('addResolution')
            ->assertHasNoErrors();

        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertSame('Replaced the sensor', $report->fresh()->resolutions()->first()->description);

        Livewire::test(MalfunctionReports::class)
            ->set('status', 'open')
            ->assertSee('No reports in this view.')
            ->set('status', 'resolved')
            ->assertSee('Pressure alarm fault');
    }

    public function test_disinfection_log_keeps_its_session_link_and_pivots(): void
    {
        $session = $this->makeSession();
        $machine = DialysisMachine::create([
            'serial_no' => 'DM-100',
            'status' => 'active',
        ]);
        $type = DialysisDisinfectionType::create(['name' => 'Chemical', 'active' => true]);

        Livewire::test(DisinfectionLogs::class)
            ->set('sessionId', (string) $session->id)
            ->set('selectedMachines', [$machine->id])
            ->set('selectedTypes', [$type->id])
            ->set('comment', 'Post-treatment clean')
            ->call('addLog')
            ->assertHasNoErrors();

        $log = $session->fresh()->disinfectionLogs()->firstOrFail();
        $this->assertSame('DM-100', $log->machines()->first()->serial_no);
        $this->assertSame('Chemical', $log->types()->first()->name);
        $this->assertSame($this->user->id, $log->done_by_id);

        Livewire::test(DisinfectionLogs::class)
            ->call('reviewLog', $log->id, true);

        $this->assertSame($this->user->id, $log->fresh()->reviewed_by_id);
        $this->assertTrue($log->fresh()->passed);
    }

    public function test_register_filters_and_csv_export_match_the_sessions(): void
    {
        $included = $this->makeSession(['scheduled_at' => now()->parse('2026-11-10 10:00:00')]);
        $excluded = $this->makeSession(['scheduled_at' => now()->parse('2026-10-05 10:00:00')]);

        Billing::factory()->create([
            'dialysis_session_id' => $included->id,
            'bill_ref' => $included->bill_ref,
            'service' => 'Dialysis',
            'amount' => 45000,
            'branch_id' => $this->branch->id,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $filters = ['from' => '2026-11-01', 'to' => '2026-11-30'];

        $this->get(route('app.dialysis.reports.register', $filters))
            ->assertOk()
            ->assertSee($included->session_no)
            ->assertDontSee($excluded->session_no);

        $response = $this->get(route('app.dialysis.reports.register.export', $filters));
        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString($included->session_no, $response->streamedContent());
        $this->assertStringNotContainsString($excluded->session_no, $response->streamedContent());
    }

    public function test_session_summary_print_and_excel_export_include_clinical_rows(): void
    {
        $session = $this->makeSession();
        $session->prescription()->create([
            'branch_id' => $this->branch->id,
            'dialyzer_make' => 'Fresenius',
            'base_sodium_level' => 138,
        ]);
        $session->fluidEntries()->create([
            'branch_id' => $this->branch->id,
            'route' => 'iv',
            'volume' => 300,
            'administered_at' => now(),
        ]);

        $this->get(route('app.dialysis.reports.summary', $session))
            ->assertOk()
            ->assertSee($session->session_no)
            ->assertSee('Prescription')
            ->assertSee('Fresenius')
            ->assertSee('Fluid balance');

        $response = $this->get(route('app.dialysis.reports.export', $session));
        $response->assertOk();
        $this->assertStringContainsString('xlsx', $response->headers->get('content-disposition'));
    }

    public function test_utilisation_counts_sessions_hours_and_outcomes(): void
    {
        $this->makeSession([
            'status' => DialysisSession::STATUS_COMPLETED,
            'outcome' => DialysisSession::OUTCOME_SUCCESS,
            'started_at' => now()->subHours(4),
            'ended_at' => now(),
            'scheduled_at' => now()->subDay(),
        ]);
        $this->makeSession(['scheduled_at' => now()->subDay()]);

        $this->get(route('app.dialysis.reports.utilisation'))
            ->assertOk()
            ->assertSee('By Station')
            ->assertSee('By Machine')
            ->assertSee('Treatment hours');
    }

    public function test_registration_fee_is_configured_on_the_dialysis_type(): void
    {
        Livewire::test(DialysisManager::class)
            ->call('openCreate')
            ->set('name', 'Hemodialysis')
            ->set('price', 45000)
            ->set('registrationFee', 2500)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('dialysis', [
            'name' => 'Hemodialysis',
            'registration_fee' => 2500,
        ]);
    }

    public function test_legacy_dialyses_table_has_been_dropped(): void
    {
        $this->assertFalse(Schema::hasTable('dialyses'));
        $this->assertTrue(Schema::hasTable('dialysis'));
    }

    public function test_maintenance_and_report_routes_require_read_permission(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $session = $this->makeSession();

        $this->get(route('app.dialysis.maintenance'))->assertForbidden();
        $this->get(route('app.dialysis.reports.register'))->assertForbidden();
        $this->get(route('app.dialysis.reports.utilisation'))->assertForbidden();
        $this->get(route('app.dialysis.reports.summary', $session))->assertForbidden();
        $this->get(route('app.dialysis.reports.export', $session))->assertForbidden();
    }
}
