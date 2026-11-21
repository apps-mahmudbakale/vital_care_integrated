<?php

namespace Tests\Feature\Dialysis;

use App\Models\Branch;
use App\Models\Billing;
use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use App\Services\DialysisSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SessionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);

        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);

        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch);
        foreach (['read-dialysis', 'create-dialysis', 'update-dialysis', 'delete-dialysis'] as $permission) {
            $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($this->user);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function schedule(array $overrides = []): DialysisSession
    {
        $dialysis = Dialysis::factory()->create(['price' => 45000]);
        $patient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        return app(DialysisSessionService::class)->schedule(array_merge([
            'patient_id' => $patient->id,
            'dialysis_id' => $dialysis->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ], $overrides));
    }

    public function test_scheduling_creates_a_session_and_a_bill_from_the_tariff(): void
    {
        $session = $this->schedule();

        $this->assertSame(DialysisSession::STATUS_SCHEDULED, $session->status);
        $this->assertStringStartsWith('DLS-', $session->session_no);
        $this->assertStringStartsWith('DIAL-', $session->bill_ref);
        $this->assertEquals(45000, $session->fresh()->amount_billed);

        $this->assertDatabaseHas('billings', [
            'bill_ref' => $session->bill_ref,
            'dialysis_session_id' => $session->id,
            'amount' => 45000,
            'status' => Billing::STATUS_UNPAID,
        ]);
    }

    public function test_starting_a_session_is_not_blocked_by_an_unpaid_bill(): void
    {
        $session = $this->schedule();

        $this->assertDatabaseHas('billings', [
            'bill_ref' => $session->bill_ref,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $started = app(DialysisSessionService::class)->start($session);

        $this->assertSame(DialysisSession::STATUS_IN_PROGRESS, $started->status);
        $this->assertNotNull($started->started_at);
    }

    public function test_invalid_state_transitions_are_rejected(): void
    {
        $session = $this->schedule();
        $service = app(DialysisSessionService::class);

        try {
            $service->complete($session, DialysisSession::OUTCOME_SUCCESS);
            $this->fail('Completing a scheduled session should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame(DialysisSession::STATUS_SCHEDULED, $session->fresh()->status);
        }

        $service->start($session);
        $service->complete($session, DialysisSession::OUTCOME_SUCCESS);

        try {
            $service->start($session->fresh());
            $this->fail('Restarting a completed session should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame(DialysisSession::STATUS_COMPLETED, $session->fresh()->status);
        }

        try {
            $service->cancel($session->fresh());
            $this->fail('Cancelling a completed session should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame(DialysisSession::STATUS_COMPLETED, $session->fresh()->status);
        }
    }

    public function test_completion_requires_an_outcome_and_stamps_the_actor(): void
    {
        $session = $this->schedule();
        $service = app(DialysisSessionService::class);

        $service->start($session);

        try {
            $service->complete($session, 'not-an-outcome');
            $this->fail('An invalid outcome should be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame(DialysisSession::STATUS_IN_PROGRESS, $session->fresh()->status);
        }

        $completed = $service->complete($session, DialysisSession::OUTCOME_SUCCESS);

        $this->assertSame(DialysisSession::STATUS_COMPLETED, $completed->status);
        $this->assertSame(DialysisSession::OUTCOME_SUCCESS, $completed->outcome);
        $this->assertNotNull($completed->concluded_at);
        $this->assertSame($this->user->id, $completed->concluded_by_id);
    }

    public function test_cancelling_a_session_voids_its_bill(): void
    {
        $session = $this->schedule();

        $cancelled = app(DialysisSessionService::class)->cancel($session);

        $this->assertSame(DialysisSession::STATUS_CANCELLED, $cancelled->status);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame($this->user->id, $cancelled->cancelled_by_id);
        $this->assertDatabaseHas('billings', [
            'bill_ref' => $session->bill_ref,
            'status' => Billing::STATUS_VOID,
        ]);
    }

    public function test_room_assignment_rejects_overlapping_bookings(): void
    {
        $service = app(DialysisSessionService::class);
        $station = DialysisStation::factory()->create(['branch_id' => $this->branch->id]);
        $otherStation = DialysisStation::factory()->create(['branch_id' => $this->branch->id]);

        $first = $this->schedule();
        $second = $this->schedule();

        $service->setRoom($first, [
            'station_id' => $station->id,
            'scheduled_start' => '2026-11-21 08:00:00',
            'scheduled_end' => '2026-11-21 12:00:00',
        ]);

        try {
            $service->setRoom($second, [
                'station_id' => $station->id,
                'scheduled_start' => '2026-11-21 10:00:00',
                'scheduled_end' => '2026-11-21 14:00:00',
            ]);
            $this->fail('An overlapping station booking should be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('already booked', $exception->getMessage());
        }

        $service->setRoom($second, [
            'station_id' => $otherStation->id,
            'scheduled_start' => '2026-11-21 10:00:00',
            'scheduled_end' => '2026-11-21 14:00:00',
        ]);

        $this->assertSame($otherStation->id, $second->fresh()->station_id);
    }
}
