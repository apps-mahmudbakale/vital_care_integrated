<?php

namespace App\Livewire\Appointments;

use App\Livewire\DataTable;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\CheckIn;
use Illuminate\Database\Eloquent\Builder;

class AppointmentList extends DataTable
{
    public $status_filter = '';
    public $view = 'calendar'; // 'calendar' or 'list'

    protected $listeners = [
        'refreshAppointments' => '$refresh',
        'updateAppointment' => 'updateAppointmentTime'
    ];

    protected function query(): Builder
    {
        return Appointment::with(['patient.user', 'appointmentType', 'clinic', 'specialty', 'checkIn'])
            ->when(auth()->user()->hasRole('patient'), function($query) {
                 $query->whereHas('patient', function($q) {
                     $q->where('user_id', auth()->id());
                 });
            })
            ->when($this->status_filter, function($query) {
                $query->where('status', $this->status_filter);
            });
    }

    protected function applySearch(Builder $query): void
    {
        if (! $this->search) {
            return;
        }

        $query->whereHas('patient', function($q) {
            $q->whereHas('user', function($uq) {
                $uq->where('firstname', 'like', '%' . $this->search . '%')
                  ->orWhere('lastname', 'like', '%' . $this->search . '%');
            })
            ->orWhere('hospital_no', 'like', '%' . $this->search . '%');
        });
    }

    protected function allowedSortColumns(): array
    {
        return ['start_at', 'status', 'created_at'];
    }

    protected function searchableColumns(): array
    {
        return [];
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function updateStatus($id, $status)
    {
        $appointment = Appointment::find($id);
        if ($appointment) {
            $appointment->update(['status' => $status]);
            $this->dispatch('notify', ['type' => 'success', 'message' => "Appointment marked as $status."]);
            $this->dispatch('refreshCalendar');
        }
    }

    public function cancel($id, $reason = null)
    {
        $appointment = Appointment::find($id);
        if (! $appointment) {
            return;
        }

        $charted = $appointment->checkIn()
            ->where('status', 'completed')
            ->orWhereNotNull('charted_at')
            ->exists();

        if ($charted) {
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Cannot cancel — this visit has already been charted.']);
            return;
        }

        $appointment->update(['status' => 'Cancelled']);
        $this->voidConsultationCharges($appointment, $reason);

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Appointment cancelled and consultation charge voided.']);
        $this->dispatch('refreshCalendar');
    }

    public function delete($id)
    {
        $appointment = Appointment::find($id);
        if ($appointment) {
            $this->voidConsultationCharges($appointment);
        }

        Appointment::destroy($id);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Appointment deleted successfully.']);
        $this->dispatch('refreshCalendar');
    }

    /**
     * Void every outstanding consultation charge raised for the appointment
     * (booking-time and check-in-time), refunding anything already paid.
     */
    private function voidConsultationCharges(Appointment $appointment, ?string $reason = null): void
    {
        $refs = Billing::where('service', 'like', 'consultation:%')
            ->where('bill_ref', 'like', 'CONSULT-' . $appointment->id . '-%')
            ->where('status', '!=', Billing::STATUS_VOID)
            ->pluck('bill_ref')
            ->unique();

        $void = app(\App\Services\Billing\RequestChargeService::class);
        foreach ($refs as $ref) {
            $void->voidForBillRef($ref, 'consultation', 'Appointment cancelled' . ($reason ? ': ' . $reason : ''));
        }
    }

    public function updateAppointmentTime($id, $start, $end)
    {
        $appointment = Appointment::find($id);
        if ($appointment) {
            $appointment->update([
                'start_at' => $start,
                'end_at' => $end,
            ]);
            $this->dispatch('notify', ['type' => 'success', 'message' => 'Appointment rescheduled.']);
        }
    }

    public function checkIn($id)
    {
        $appointment = Appointment::with('specialty')->find($id);
        if (!$appointment) return;

        // Prevent double check-in
        if ($appointment->checkIn()->exists()) {
            $this->dispatch('notify', ['type' => 'warning', 'message' => 'Patient is already checked in.']);
            return;
        }

        \DB::transaction(function () use ($appointment) {
            // 1. Create the CheckIn record
            $checkIn = CheckIn::create([
                'patient_id'          => $appointment->patient_id,
                'appointment_id'      => $appointment->id,
                'clinic_id'           => $appointment->clinic_id,
                'specialty_id'        => $appointment->specialty_id,
                'appointment_type_id' => $appointment->appointment_type_id,
                'check_in_date'       => now(),
            ]);

            // 2. Charge consultation fee if booking didn't already raise one
            //    (appointments created before booking-time charging have none).
            $specialty = $appointment->specialty;
            $patient = $appointment->patient;

            $alreadyCharged = Billing::where('service', 'like', 'consultation:%')
                ->where('bill_ref', 'like', 'CONSULT-' . $appointment->id . '-%')
                ->exists();

            if ($specialty && $patient && ! $alreadyCharged) {
                $billRef = 'CONSULT-' . $appointment->id . '-' . now()->timestamp;

                app(\App\Services\Billing\BillingService::class)->createCharge(
                    $specialty,
                    'consultation',
                    $billRef,
                    $patient,
                    1,
                    ['follow_up' => (bool) $appointment->is_follow_up]
                );
            }

            // 3. Update appointment status
            $appointment->update(['status' => 'Checked-in']);

            // 4. Queue the visit: vitals (nursing) first, consultation held until triage is done
            app(\App\Services\QueueService::class)
                ->queueVisitForCheckIn($checkIn, auth()->user());
        });

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Visit started! Patient checked in and consultation fee billed.']);
        $this->dispatch('refreshCalendar');
    }

    public function getEvents()
    {
        return Appointment::with(['patient.user', 'appointmentType', 'clinic', 'specialty', 'creator'])
            ->when(auth()->user()->hasRole('patient'), function($query) {
                 $query->whereHas('patient', function($q) {
                     $q->where('user_id', auth()->id());
                 });
            })
            ->get()
            ->map(function ($appointment) {
                $specialty     = $appointment->specialty;
                $isFollowUp    = $appointment->is_follow_up;
                $consultPrice  = $isFollowUp
                    ? ($specialty?->follow_up_price ?? 0)
                    : ($specialty?->price ?? 0);

                $creator = $appointment->creator;
                $creatorName = $creator
                    ? trim(($creator->firstname ?? '') . ' ' . ($creator->lastname ?? ''))
                    : 'System';

                $patientName = trim(($appointment->patient?->user?->firstname ?? '') . ' ' . ($appointment->patient?->user?->lastname ?? ''));
                $typeName = $appointment->appointmentType?->name ?? 'Appointment';

                return [
                    'id' => $appointment->id,
                    'title' => ($patientName ?: 'Patient') . ' (' . $typeName . ')',
                    'start' => $appointment->start_at->toIso8601String(),
                    'end'   => $appointment->end_at->toIso8601String(),
                    'allDay' => $appointment->is_all_day,
                    'extendedProps' => [
                        'status'           => $appointment->status,
                        'hospital_no'      => $appointment->patient?->hospital_no ?? '—',
                        'patient_name'     => $patientName ?: '—',
                        'appointment_type' => $typeName,
                        'clinic'           => $appointment->clinic?->name ?? '—',
                        'specialty'        => $appointment->specialty?->name ?? '—',
                        'notes'            => $appointment->notes ?? '',
                        'is_follow_up'     => $appointment->is_follow_up,
                        'is_all_day'       => $appointment->is_all_day,
                        'start_formatted'  => $appointment->start_at->format('M j, Y  h:i A'),
                        'end_formatted'    => $appointment->end_at->format('M j, Y  h:i A'),
                        'creator_name'     => $creatorName,
                        'created_by_id'    => $appointment->created_by,
                        'consult_price'    => $consultPrice,
                        'has_checkin'      => $appointment->checkIn()->exists(),
                        'is_charted'       => (bool) ($appointment->checkIn?->charted_at || $appointment->checkIn?->status === 'completed'),
                    ],
                    'backgroundColor' => $this->getStatusColor($appointment->status),
                    'borderColor'     => $this->getStatusColor($appointment->status),
                    'textColor'       => '#ffffff',
                ];
            })->toArray();
    }

    private function getStatusColor($status)
    {
        return match($status) {
            'Scheduled' => '#7367f0', // primary
            'Checked-in' => '#00bad1', // info
            'In Progress' => '#ff9f43', // warning
            'Completed' => '#28c76f', // success
            'Cancelled' => '#ea5455', // danger
            default => '#a8aaae' // secondary
        };
    }

    public function toggleView($view)
    {
        $this->view = $view;
    }

    public function render()
    {
        $appointments = $this->rows();

        // Build a set of appointment IDs whose consultation bill is settled
        // bill_ref format: CONSULT-{appointment_id}-{timestamp}
        $appointmentIds = $appointments->pluck('id')->toArray();
        $consultPaidIds = [];

        if (!empty($appointmentIds)) {
            $paidBills = Billing::where('service', 'like', 'consultation:%')
                ->where('status', Billing::STATUS_PAID)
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

        return view('livewire.appointments.appointment-list', [
            'appointments'   => $appointments,
            'consultPaidIds' => $consultPaidIds,
        ]);
    }
}
