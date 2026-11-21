<?php

namespace App\Services;

use App\Models\Billing;
use Carbon\Carbon;
use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Models\DialysisTask;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Services\Billing\BillingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Single transaction boundary for the dialysis session lifecycle.
 *
 * The state machine lives here (not in model save() hooks) so side effects —
 * billing on creation and voiding on cancellation — commit atomically with
 * the status change. Starting a session never checks payment status.
 */
class DialysisSessionService
{
    public function __construct(private BillingService $billing) {}

    /**
     * @param array<string, mixed> $data
     */
    public function schedule(array $data): DialysisSession
    {
        $patient = Patient::findOrFail($data['patient_id']);
        $dialysis = Dialysis::findOrFail($data['dialysis_id']);
        $sessionNo = $this->generateSessionNo();
        $billRef = $this->generateBillRef();

        return DB::transaction(function () use ($data, $patient, $dialysis, $sessionNo, $billRef) {
            $session = DialysisSession::create([
                'patient_id' => $patient->id,
                'dialysis_id' => $dialysis->id,
                'user_id' => $data['user_id'] ?? auth()->id(),
                'session_no' => $sessionNo,
                'schedule' => $data['schedule'] ?? DialysisSession::SCHEDULE_MORNING,
                'scheduled_at' => $data['scheduled_at'],
                'diabetic' => (bool) ($data['diabetic'] ?? false),
                'nephrologist_id' => $data['nephrologist_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'presenting_complaint' => $data['presenting_complaint'] ?? null,
                'treatment_plan' => $data['treatment_plan'] ?? null,
                'status' => DialysisSession::STATUS_SCHEDULED,
                'bill_ref' => $billRef,
                'branch_id' => $data['branch_id'] ?? $patient->branch_id ?? session('active_branch_id'),
            ]);

            $charge = $this->chargeForSession($session, $dialysis, $patient, $billRef);
            $session->update([
                'amount_billed' => $charge->payable_amount ?? $charge->amount,
            ]);

            return $session->load(['patient.user', 'dialysis', 'bills']);
        });
    }

    public function start(DialysisSession $session): DialysisSession
    {
        $session->assertTransitionTo(DialysisSession::STATUS_IN_PROGRESS);

        $session->update([
            'status' => DialysisSession::STATUS_IN_PROGRESS,
            'started_at' => $session->started_at ?? now(),
        ]);

        return $session;
    }

    public function complete(DialysisSession $session, string $outcome): DialysisSession
    {
        $session->assertTransitionTo(DialysisSession::STATUS_COMPLETED);

        if (!array_key_exists($outcome, DialysisSession::OUTCOMES)) {
            throw new InvalidArgumentException('A valid treatment outcome is required.');
        }

        return DB::transaction(function () use ($session, $outcome) {
            $session->update([
                'status' => DialysisSession::STATUS_COMPLETED,
                'outcome' => $outcome,
                'ended_at' => $session->ended_at ?? now(),
                'concluded_at' => now(),
                'concluded_by_id' => auth()->id(),
            ]);

            $this->finishTasks($session, DialysisTask::STATUS_COMPLETED);

            return $session->load('tasks');
        });
    }

    public function cancel(DialysisSession $session): DialysisSession
    {
        $session->assertTransitionTo(DialysisSession::STATUS_CANCELLED);

        return DB::transaction(function () use ($session) {
            $session->update([
                'status' => DialysisSession::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by_id' => auth()->id(),
            ]);

            $this->finishTasks($session, DialysisTask::STATUS_CANCELLED);
            $this->voidBills($session);

            return $session->load('tasks');
        });
    }

    /**
     * Close every still-open nursing task when the session concludes.
     *
     * Kept inside the session's transaction so a task can never be left open
     * for a completed or cancelled treatment.
     */
    private function finishTasks(DialysisSession $session, string $status): void
    {
        $session->tasks()
            ->where('status', DialysisTask::STATUS_PENDING)
            ->update([
                'status' => $status,
                'processed_by_id' => auth()->id(),
                'processed_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function setRoom(DialysisSession $session, array $data): DialysisSession
    {
        if (!in_array($session->status, [
            DialysisSession::STATUS_SCHEDULED,
            DialysisSession::STATUS_IN_PROGRESS,
        ], true)) {
            throw new InvalidArgumentException('The room cannot be changed for this session.');
        }

        $station = DialysisStation::findOrFail($data['station_id']);
        $start = $data['scheduled_start'] ?? null;
        $end = $data['scheduled_end'] ?? null;
        $machineId = $data['machine_id'] ?? null;

        if (!$start || !$end) {
            throw new InvalidArgumentException('A start and end time are required.');
        }

        $start = $start instanceof \DateTimeInterface ? Carbon::instance($start) : Carbon::parse($start);
        $end = $end instanceof \DateTimeInterface ? Carbon::instance($end) : Carbon::parse($end);

        if ($start->greaterThanOrEqualTo($end)) {
            throw new InvalidArgumentException('The session end time must be after its start time.');
        }

        return DB::transaction(function () use ($session, $station, $start, $end, $machineId) {
            $conflict = DialysisSession::where('station_id', $station->id)
                ->whereKeyNot($session->id)
                ->whereNotIn('status', [
                    DialysisSession::STATUS_COMPLETED,
                    DialysisSession::STATUS_CANCELLED,
                ])
                ->whereNotNull('scheduled_start')
                ->whereNotNull('scheduled_end')
                ->where('scheduled_start', '<', $end)
                ->where('scheduled_end', '>', $start)
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new InvalidArgumentException('This station is already booked for the selected time.');
            }

            $session->update([
                'station_id' => $station->id,
                'scheduled_start' => $start,
                'scheduled_end' => $end,
                'machine_id' => $machineId,
            ]);

            return $session->load('station', 'machine');
        });
    }

    private function chargeForSession(
        DialysisSession $session,
        Dialysis $dialysis,
        Patient $patient,
        string $billRef
    ): Billing {
        $serviceItem = $this->syncTariff($dialysis);

        $charge = $this->billing->createCharge(
            $serviceItem,
            'dialysis',
            $billRef,
            $patient,
            1,
            ['branch_id' => $session->branch_id, 'label' => $dialysis->name]
        );

        $charge->update(['dialysis_session_id' => $session->id]);

        return $charge;
    }

    /**
     * Keep the dialysis service item's self-pay tariff aligned with the
     * configured catalog price so `BillingService::priceFor()` resolves a real
     * amount instead of falling back to zero.
     */
    private function syncTariff(Dialysis $dialysis): ServiceItem
    {
        $item = $dialysis->serviceItem
            ?: $dialysis->serviceItem()->firstOrCreate(
                [],
                ['description' => $dialysis->name, 'category' => 'dialysis']
            );

        $plan = $this->billing->defaultPlan();

        if ($plan) {
            ServiceItemCost::updateOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $plan->id],
                [
                    'price' => $dialysis->price,
                    'co_pay' => 100,
                    'is_covered' => true,
                ]
            );
        }

        return $item;
    }

    private function voidBills(DialysisSession $session): void
    {
        if (!$session->bill_ref) {
            return;
        }

        Billing::where('bill_ref', $session->bill_ref)
            ->orWhere('dialysis_session_id', $session->id)
            ->get()
            ->each(fn (Billing $billing) => $this->billing->void($billing));
    }

    private function generateSessionNo(): string
    {
        do {
            $number = 'DLS-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (DialysisSession::withoutGlobalScopes()->where('session_no', $number)->exists());

        return $number;
    }

    private function generateBillRef(): string
    {
        do {
            $reference = 'DIAL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Billing::where('bill_ref', $reference)->exists());

        return $reference;
    }
}
