<?php

namespace Tests\Feature\Dialysis;

use App\Livewire\Dialysis\Checklist;
use App\Livewire\Dialysis\Consent;
use App\Livewire\Dialysis\Consumables;
use App\Livewire\Dialysis\FluidChart;
use App\Livewire\Dialysis\NursingTasks;
use App\Livewire\Settings\DialysisOperationsManager;
use App\Models\Branch;
use App\Models\Consumable;
use App\Models\ConsumableCategory;
use App\Models\ConsumableRequest;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\DialysisTask;
use App\Models\Patient;
use App\Models\User;
use App\Services\DialysisSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OperationsTest extends TestCase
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

    public function test_checklist_items_are_added_and_toggled_within_one_session(): void
    {
        $session = $this->makeSession();
        $other = $this->makeSession();

        Livewire::test(Checklist::class, ['dialysisSession' => $session])
            ->set('description', 'Prime the machine')
            ->call('addItem')
            ->assertHasNoErrors()
            ->assertSet('description', '');

        $item = $session->fresh()->checklistItems()->first();
        $this->assertNotNull($item);
        $this->assertFalse($item->is_done);

        Livewire::test(Checklist::class, ['dialysisSession' => $session])
            ->call('toggleItem', $item->id);

        $this->assertTrue($session->fresh()->checklistItems()->first()->is_done);
        $this->assertSame($this->user->id, $session->fresh()->checklistItems()->first()->done_by_id);
        $this->assertSame(0, $other->fresh()->checklistItems()->count());
    }

    public function test_nursing_tasks_close_automatically_when_a_session_completes(): void
    {
        $session = $this->makeSession(['status' => DialysisSession::STATUS_IN_PROGRESS, 'started_at' => now()]);

        $session->tasks()->create([
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'description' => 'Monitor blood pressure',
            'status' => DialysisTask::STATUS_PENDING,
        ]);

        $completed = app(DialysisSessionService::class)->complete($session, DialysisSession::OUTCOME_SUCCESS);

        $task = $completed->tasks()->first();
        $this->assertSame(DialysisTask::STATUS_COMPLETED, $task->status);
        $this->assertSame($this->user->id, $task->processed_by_id);
        $this->assertNotNull($task->processed_at);
    }

    public function test_pending_tasks_are_cancelled_when_a_session_is_cancelled(): void
    {
        $session = $this->makeSession();

        $session->tasks()->create([
            'branch_id' => $this->branch->id,
            'user_id' => $this->user->id,
            'description' => 'Prepare consumables',
            'status' => DialysisTask::STATUS_PENDING,
        ]);

        $cancelled = app(DialysisSessionService::class)->cancel($session);

        $this->assertSame(DialysisTask::STATUS_CANCELLED, $cancelled->tasks()->first()->status);
    }

    public function test_fluid_entries_record_volumes_and_running_total(): void
    {
        $session = $this->makeSession();

        Livewire::test(FluidChart::class, ['dialysisSession' => $session])
            ->set('route', 'iv')
            ->set('volume', '250.5')
            ->call('addEntry')
            ->assertHasNoErrors()
            ->set('route', 'oral')
            ->set('volume', '100')
            ->call('addEntry')
            ->assertHasNoErrors()
            ->assertSee('350.5');

        $this->assertSame(2, $session->fresh()->fluidEntries()->count());
        $this->assertEquals(350.5, (float) $session->fresh()->fluidEntries()->sum('volume'));
    }

    public function test_consumables_create_a_linked_request_without_touching_stock_or_billing(): void
    {
        $session = $this->makeSession();

        $category = ConsumableCategory::create(['name' => 'Dialysis']);
        $consumable = Consumable::create([
            'category_id' => $category->id,
            'name' => 'Dialyzer',
            'price' => 5000,
        ]);

        Livewire::test(Consumables::class, ['dialysisSession' => $session])
            ->set('consumableId', (string) $consumable->id)
            ->set('quantity', 2)
            ->call('addUse')
            ->assertHasNoErrors();

        $use = $session->fresh()->consumableUses()->first();
        $this->assertNotNull($use);
        $this->assertSame('Dialyzer', $use->item);
        $this->assertSame(2, $use->quantity);

        $request = ConsumableRequest::findOrFail($use->consumable_request_id);
        $this->assertSame($session->id, $request->dialysis_session_id);
        $this->assertSame($session->patient_id, $request->patient_id);
        $this->assertSame('pending', $request->status);
        $this->assertSame(0, (int) $consumable->fresh()->stock_quantity);
    }

    public function test_consent_signature_is_stored_and_can_be_printed_only_from_its_own_session(): void
    {
        Storage::fake('public');

        $session = $this->makeSession();
        $other = $this->makeSession();
        $signature = 'data:image/png;base64,' . base64_encode('fake-signature-bytes');

        Livewire::test(Consent::class, ['dialysisSession' => $session])
            ->set('relationship', 'Guardian')
            ->set('signedBy', 'Jane Doe')
            ->set('signature', $signature)
            ->call('saveConsent')
            ->assertHasNoErrors();

        $consent = $session->fresh()->consents()->first();
        $this->assertNotNull($consent);
        $this->assertSame('Jane Doe', $consent->signed_by);
        $this->assertSame('Guardian', $consent->relationship);
        Storage::disk('public')->assertExists($consent->signature_path);
        $this->assertSame(0, $other->fresh()->consents()->count());

        $this->get(route('app.dialysis.consent.print', [$session, $consent]))->assertOk();
        $this->get(route('app.dialysis.consent.print', [$other, $consent]))->assertNotFound();
    }

    public function test_stations_and_machines_can_be_managed_and_items_with_sessions_are_kept(): void
    {
        Livewire::test(DialysisOperationsManager::class)
            ->call('openStationCreate')
            ->set('stationForm.name', 'Station A')
            ->set('stationForm.code', 'SA')
            ->set('stationForm.capacity', 2)
            ->call('saveStation')
            ->assertHasNoErrors()
            ->assertSee('Station A');

        $station = DialysisStation::where('name', 'Station A')->firstOrFail();
        $stationId = $station->id;

        Livewire::test(DialysisOperationsManager::class)
            ->call('openMachineCreate')
            ->set('machineForm.serial_no', 'DM-001')
            ->set('machineForm.description', 'Main unit')
            ->call('saveMachine')
            ->assertHasNoErrors()
            ->assertSee('DM-001');

        $machine = \App\Models\DialysisMachine::where('serial_no', 'DM-001')->firstOrFail();
        $machineId = $machine->id;

        $this->makeSession(['station_id' => $stationId, 'machine_id' => $machineId]);

        Livewire::test(DialysisOperationsManager::class)
            ->call('deleteStation', $stationId)
            ->call('deleteMachine', $machineId);

        $this->assertNotNull(DialysisStation::find($stationId));
        $this->assertNotNull(\App\Models\DialysisMachine::find($machineId));
    }

    public function test_read_only_users_cannot_mutate_operational_records(): void
    {
        $user = User::factory()->create();
        $user->branches()->attach($this->branch);
        $user->givePermissionTo(Permission::findOrCreate('read-dialysis', 'web'));
        $this->actingAs($user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $session = $this->makeSession();

        Livewire::test(Checklist::class, ['dialysisSession' => $session])
            ->set('description', 'Should not save')
            ->call('addItem')
            ->assertForbidden();

        Livewire::test(NursingTasks::class, ['dialysisSession' => $session])
            ->set('description', 'Should not save')
            ->call('addTask')
            ->assertForbidden();

        $this->assertSame(0, $session->fresh()->checklistItems()->count());
        $this->assertSame(0, $session->fresh()->tasks()->count());
    }
}
