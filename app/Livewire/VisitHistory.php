<?php

namespace App\Livewire;

use App\Models\Billing;
use Livewire\Component;

class VisitHistory extends Component
{
    public $patient;

    protected $listeners = ['refreshVisits' => '$refresh'];

    public function mount(\App\Models\Patient $patient)
    {
        $this->patient = $patient;
    }

    public function cancelVisit($checkInId, $reason = null)
    {
        $checkIn = \App\Models\CheckIn::with(['queueEntries', 'appointment'])->find($checkInId);
        if (! $checkIn) {
            return;
        }

        if (in_array($checkIn->status, ['completed', 'concluded']) || $checkIn->charted_at) {
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Cannot cancel — this visit has already been charted.']);
            return;
        }

        if ($checkIn->status === 'cancelled') {
            return;
        }

        $voidReason = 'Visit cancelled' . ($reason ? ': ' . $reason : '');

        \DB::transaction(function () use ($checkIn, $voidReason) {
            $queue = app(\App\Services\QueueService::class);
            foreach ($checkIn->queueEntries()->whereNotIn('status', ['completed', 'cancelled'])->get() as $entry) {
                try {
                    $queue->cancelQueueEntry($entry, $voidReason, auth()->user());
                } catch (\Throwable $e) {
                    // Already closed — skip
                }
            }

            $checkIn->update(['status' => 'cancelled']);

            $appointment = $checkIn->appointment;
            if ($appointment) {
                $appointment->update(['status' => 'Cancelled']);

                $refs = Billing::where('service', 'like', 'consultation:%')
                    ->where('bill_ref', 'like', 'CONSULT-' . $appointment->id . '-%')
                    ->where('status', '!=', Billing::STATUS_VOID)
                    ->pluck('bill_ref')
                    ->unique();

                $void = app(\App\Services\Billing\RequestChargeService::class);
                foreach ($refs as $ref) {
                    $void->voidForBillRef($ref, 'consultation', $voidReason);
                }
            }

            $this->cancelVisitRequests($checkIn, $voidReason);
        });

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Visit cancelled and consultation charge voided.']);
        $this->dispatch('refreshVisits');
    }

    /**
     * Cancel every open service request raised during the visit (lab,
     * radiology, pharmacy, consumables) and reverse its charges — mirrors
     * the per-module cancel actions.
     */
    private function cancelVisitRequests(\App\Models\CheckIn $checkIn, string $reason): void
    {
        $void = app(\App\Services\Billing\RequestChargeService::class);

        foreach (\App\Models\LabRequest::where('check_in_id', $checkIn->id)
            ->whereNotIn('status', ['completed', 'cancelled'])->get() as $request) {
            $request->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
            $void->voidForBillRef($request->request_ref, ['laboratory', 'lab'], $reason);
        }

        foreach (\App\Models\RadiologyRequest::where('check_in_id', $checkIn->id)
            ->whereNotIn('status', ['completed', 'cancelled'])->get() as $request) {
            $request->update(['status' => 'cancelled', 'cancellation_reason' => $reason]);
            $void->voidForBillRef($request->request_ref, 'radiology', $reason);
        }

        foreach (\App\Models\DrugRequest::where('check_in_id', $checkIn->id)
            ->whereNotIn('status', ['done', 'cancelled'])
            ->where('fulfilled_quantity', '<=', 0)->get() as $request) {
            $request->update(['status' => 'cancelled', 'notes' => $reason]);
            $void->voidForBillRef($request->bill_ref, 'pharmacy', $reason);
        }

        foreach (\App\Models\ConsumableRequest::where('check_in_id', $checkIn->id)
            ->whereNotIn('status', ['done', 'cancelled'])->get() as $request) {
            if ($request->status === 'packaged' && $request->batch_id) {
                \App\Models\ConsumableBatch::where('id', $request->batch_id)
                    ->increment('quantity', (int) $request->quantity);
            }

            $request->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);

            $void->voidForBillRef($request->bill_ref, 'consumable', $reason, $request->consumable_id);
        }
    }

    public function render()
    {
        $history = $this->patient->checkIns()
            ->with(['clinic', 'appointmentType', 'specialty', 'appointment'])
            ->latest('check_in_date')
            ->get();

        // Build set of appointment IDs whose consultation bill is paid
        $appointmentIds = $history->pluck('appointment_id')->filter()->toArray();
        $consultPaidIds = [];

        if (!empty($appointmentIds)) {
            $paidBills = Billing::where('service', 'like', 'consultation:%')
                ->where('status', \App\Models\Billing::STATUS_PAID)
                ->get(['bill_ref']);

            foreach ($paidBills as $bill) {
                if (preg_match('/^CONSULT-(\d+)-/', $bill->bill_ref, $m)) {
                    $aid = (int) $m[1];
                    if (in_array($aid, $appointmentIds)) {
                        $consultPaidIds[$aid] = true;
                    }
                }
            }
        }

        return view('livewire.visit-history', [
            'history'        => $history,
            'consultPaidIds' => $consultPaidIds,
        ]);
    }
}
