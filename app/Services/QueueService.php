<?php

namespace App\Services;

use App\Models\QueueEntry;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * Service class for managing patient queue/waiting list operations.
 */
class QueueService
{
    /**
     * Service types that represent a patient-facing waiting line, with the
     * department that owns them.
     */
    public const DEPARTMENTS = [
        'consultation' => 'Consultation',
        'nursing'      => 'Nursing',
        'laboratory'   => 'Laboratory',
        'pathology'    => 'Laboratory',
        'radiology'    => 'Radiology',
        'pharmacy'     => 'Pharmacy',
        'consumables'  => 'Stores',
        'procedure'    => 'Procedures',
        'medical_report' => 'Medical Reports',
    ];

    public const SERVICE_TYPES = [
        'consultation', 'nursing', 'billing', 'laboratory', 'pharmacy',
        'radiology', 'consumables', 'vaccination', 'procedure', 'pathology',
        'medical_report',
    ];

    /**
     * Create a queue entry for a patient who has checked in and is ready for service.
     *
     * @param  int  $patientId
     * @param  int  $appointmentId  (optional, for walk-ins set to null)
     * @param  string  $serviceType
     * @param  string  $departmentName
     * @param  User  $user
     * @return QueueEntry
     */
    public function createQueueEntry(int $patientId, ?int $appointmentId, string $serviceType, string $departmentName = '', User $user = null, ?int $checkInId = null): QueueEntry
    {
        return DB::transaction(function () use ($patientId, $appointmentId, $serviceType, $departmentName, $user, $checkInId) {
            $patient = Patient::findOrFail($patientId);

            // The queue line is identified by the patient's visit, so separate
            // visits never collapse into one entry.
            if (!$checkInId) {
                $checkInId = $this->currentVisitId($patientId, $appointmentId);
            }

            $departmentName = $departmentName ?: (self::DEPARTMENTS[$serviceType] ?? '');

            // Check for existing active queue entry for this patient and service
            $existing = QueueEntry::where('patient_id', $patientId)
                ->where('service_type', $serviceType)
                ->whereIn('status', ['waiting', 'in_service', 'on_hold'])
                ->when($checkInId, fn($q) => $q->where('check_in_id', $checkInId))
                ->when(!$checkInId && $appointmentId, fn($q) => $q->where('appointment_id', $appointmentId))
                ->first();

            if ($existing) {
                // Reuse the line for this visit and push it back to the front of
                // the wait without discarding its queue number.
                if (!in_array($existing->status, ['waiting', 'in_service'], true)) {
                    $existing->update([
                        'status'      => 'waiting',
                        'hold_reason' => null,
                        'held_at'     => null,
                    ]);
                }

                return $existing;
            }

            // Generate queue number
            $queueNumber = $this->generateQueueNumber($serviceType, $patientId);

            $departmentId = $departmentName
                ? Department::firstOrCreate(['name' => $departmentName])->id
                : null;

            $queueEntry = QueueEntry::create([
                'patient_id' => $patientId,
                'appointment_id' => $appointmentId,
                'check_in_id' => $checkInId,
                'department_id' => $departmentId,
                'service_type' => $serviceType,
                'queue_number' => $queueNumber,
                'status' => 'waiting',
                'priority' => 'normal',
                'check_in_time' => now(),
                'queue_entry_time' => now(),
                'branch_id' => $user?->branch_id ?? null,
                'assigned_staff_id' => $user?->id ?? null,
                'notes' => 'Queued as ' . $serviceType,
            ]);

            // Log the creation
            if ($user) {
                Log::info("Queue entry created", [
                    'queue_entry_id' => $queueEntry->id,
                    'patient_id' => $patientId,
                    'service_type' => $serviceType,
                    'queue_number' => $queueNumber,
                    'created_by' => $user->id,
                ]);
            }

            return $queueEntry;
        });
    }

    /**
     * Where "Attend" takes the user for a queue line: the screen where the
     * service actually happens.
     */
    public function attendUrl(QueueEntry $entry): string
    {
        $patient = $entry->patient_id;

        switch ($entry->service_type) {
            case 'consultation':
                return route('app.patients.show', $patient) . '#history';

            case 'nursing':
                return route('app.patients.show', $patient) . '#vitals';

            case 'pharmacy':
                return route('app.drug-requests.index', ['search' => $entry->patient?->hospital_no])
                    . '#pane-pending';

            case 'laboratory':
            case 'pathology':
                if ($first = $this->linkedRequest($entry, \App\Models\LabRequest::class)) {
                    return route('app.lab-requests.show', $first->id);
                }

                return route('app.lab-requests.index');

            case 'radiology':
                if ($first = $this->linkedRequest($entry, \App\Models\RadiologyRequest::class)) {
                    return route('app.radiology-requests.show', $first->id);
                }

                return route('app.radiology-requests.index');

            case 'consumables':
                if ($first = $this->linkedRequest($entry, \App\Models\ConsumableRequest::class)) {
                    return route('app.consumable-requests.show', $first->id);
                }

                return route('app.consumable-requests.index');

            case 'procedure':
                if ($entry->reference && \App\Models\ProcedureOrder::whereKey($entry->reference)->exists()) {
                    return route('app.procedure-orders.show', $entry->reference);
                }

                return route('app.procedure-orders.index');

            default:
                return route('app.patients.show', $patient);
        }
    }

    /**
     * First open request on this line, so repeated visits don't reopen a
     * request that has already been handled.
     */
    protected function linkedRequest(QueueEntry $entry, string $model): ?Model
    {
        if (!$entry->reference) {
            return null;
        }

        return $model::where('queue_entry_id', $entry->id)
            ->whereNotIn('status', ['done', 'completed', 'approved', 'cancelled'])
            ->orderBy('id')
            ->first()
            ?: $model::where('queue_entry_id', $entry->id)->orderBy('id')->first();
    }

    /**
     * Mark the queue lines a module has finished (collection, dispense,
     * procedure done, store issue) as completed.
     */
    public function closeServiceLines(string $serviceType, string $reference, ?int $queueEntryId = null): void
    {
        QueueEntry::where(function ($query) use ($serviceType, $reference, $queueEntryId) {
            if ($queueEntryId) {
                $query->whereKey($queueEntryId);
            }

            $query->orWhere(function ($line) use ($serviceType, $reference) {
                $line->where('service_type', $serviceType)->where('reference', $reference);
            });
        })
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->update(['status' => 'completed', 'completion_time' => now()]);
    }

    /**
     * Generate a unique queue number for the given service type.
     *
     * @param string $serviceType
     * @param int $patientId
     * @return string
     */
    protected function generateQueueNumber(string $serviceType, int $patientId): string
    {
        $datePrefix = now()->format('Ymd');

        // Get the last queue number for this service type and date
        $lastQueue = QueueEntry::where('service_type', $serviceType)
            ->where('queue_number', 'like', "$datePrefix-%")
            ->where('status', '!=', 'cancelled')
            ->latest('queue_entry_time')
            ->value('queue_number');

        if (!$lastQueue) {
            return "{$datePrefix}-001";
        }

        // Extract the sequence number and increment
        $lastNumber = (int) substr($lastQueue, strpos($lastQueue, '-') + 1);
        $nextNumber = $lastNumber + 1;

        return "{$datePrefix}-" . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Check in a patient and create/update their queue entry.
     *
     * @param  int  $patientId
     * @param  int  $appointmentId  (nullable for walk-ins)
     * @param  string  $serviceType
     * @param  string  $departmentName
     * @param  User  $user
     * @return QueueEntry
     */
    public function checkInAndQueue(int $patientId, ?int $appointmentId, string $serviceType, string $departmentName = '', User $user = null): QueueEntry
    {
        $checkIn = $this->currentVisitId($patientId, $appointmentId);

        // Create or update queue entry
        return $this->createQueueEntry($patientId, $appointmentId, $serviceType, $departmentName, $user, $checkIn);
    }

    /**
     * Resolve the visit (check-in) that new service requests belong to,
     * creating a same-day check-in when the patient has none.
     */
    public function currentVisitId(int $patientId, ?int $appointmentId = null): int
    {
        $checkIn = null;

        if ($appointmentId) {
            $checkIn = \App\Models\CheckIn::where('appointment_id', $appointmentId)->latest('id')->first();
        }

        $checkIn = $checkIn ?: \App\Models\CheckIn::where('patient_id', $patientId)
            ->whereDate('check_in_date', today())
            ->latest('id')
            ->first();

        if (!$checkIn) {
            $checkIn = \App\Models\CheckIn::create([
                'patient_id' => $patientId,
                'check_in_date' => today(),
                'appointment_id' => $appointmentId,
                'branch_id' => auth()->user()?->branch_id ?? session('active_branch_id'),
            ]);
        }

        return $checkIn->id;
    }

    /**
     * Queue a service request (lab, imaging, drugs, consumables, procedures)
     * against the patient's current visit. Requests are grouped by their
     * billing reference so one bill produces one queue line.
     */
    public function queueServiceRequest(Model $serviceRequest, string $serviceType, string $referenceField, User $user = null): QueueEntry
    {
        $reference = $serviceRequest->{$referenceField};
        $checkInId = $this->currentVisitId($serviceRequest->patient_id, $serviceRequest->queue_appointment_id ?? null);

        $entry = DB::transaction(function () use ($serviceRequest, $serviceType, $reference, $checkInId, $user) {
            $existing = $reference ? QueueEntry::where('check_in_id', $checkInId)
                ->where('service_type', $serviceType)
                ->where('reference', $reference)
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->lockForUpdate()
                ->first() : null;

            if ($existing) {
                $existing->update([
                    'status'           => 'waiting',
                    'queue_entry_time' => now(),
                ]);

                return $existing;
            }

            $entry = $this->createQueueEntry(
                $serviceRequest->patient_id,
                $serviceRequest->queue_appointment_id ?? null,
                $serviceType,
                '',
                $user,
                $checkInId
            );

            $entry->update([
                'reference' => $reference,
                'notes'     => trim($entry->notes . "\n---\nQueued {$serviceType}: {$reference}"),
            ]);

            // The doctor reviews the results, so a test requested while the
            // patient is in consultation is noted on that line: the consult is
            // not finished until the results are back.
            $consultation = $this->lineAt($checkInId, 'consultation');

            if ($consultation && $reference
                && in_array($consultation->status, ['waiting', 'in_service'], true)) {
                $consultation->update([
                    'notes' => trim($consultation->notes . "\n---\nQueued {$serviceType}: {$reference}"),
                ]);
            }

            return $entry;
        });

        if (in_array('queue_entry_id', $serviceRequest->getFillable(), true)) {
            $serviceRequest->queue_entry_id = $entry->id;
            $serviceRequest->saveQuietly();
        }

        return $entry;
    }

    /**
     * Find the open queue line of the given service for a visit.
     */
    protected function lineAt(int $checkInId, string $serviceType): ?QueueEntry
    {
        return QueueEntry::where('check_in_id', $checkInId)
            ->where('service_type', $serviceType)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->latest('id')
            ->first();
    }

    /**
     * Queue a checked-in visit: vitals (nursing) first, consultation second.
     *
     * The consultation entry is parked 'on_hold' until the nursing entry is
     * completed, so a doctor is never called before triage happens.
     *
     * @return array{nursing: QueueEntry, consultation: ?QueueEntry}
     */
    public function queueVisitForCheckIn(\App\Models\CheckIn $checkIn, User $user = null): array
    {
        return DB::transaction(function () use ($checkIn, $user) {
            $nursing = $this->createQueueEntry(
                $checkIn->patient_id,
                $checkIn->appointment_id,
                'nursing',
                '',
                $user,
                $checkIn->id
            );

            $consultation = null;
            if ($checkIn->appointment_id) {
                $consultation = $this->createQueueEntry(
                    $checkIn->patient_id,
                    $checkIn->appointment_id,
                    'consultation',
                    '',
                    $user,
                    $checkIn->id
                );

                $consultation->update([
                    'status'       => 'on_hold',
                    'hold_reason'  => 'Awaiting vitals',
                    'held_at'      => now(),
                ]);
            }

            return ['nursing' => $nursing, 'consultation' => $consultation];
        });
    }

    /**
     * Active visit for a patient today. Used when vitals are recorded outside
     * the queue screen so the two lines can still be handed over correctly.
     */
    public function activeCheckInForPatient(int $patientId): ?\App\Models\CheckIn
    {
        return \App\Models\CheckIn::where('patient_id', $patientId)
            ->whereDate('check_in_date', today())
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }

    /**
     * Recording vitals finishes the triage line, which releases the
     * consultation line held with "Awaiting vitals". Without this, staff had
     * to open the waiting list and press Release manually.
     */
    public function completeVitalsForPatient(int $patientId, ?User $user = null): void
    {
        $checkIn = $this->activeCheckInForPatient($patientId);

        if (!$checkIn) {
            return;
        }

        $nursing = QueueEntry::where('check_in_id', $checkIn->id)
            ->where('service_type', 'nursing')
            ->whereIn('status', ['waiting', 'in_service'])
            ->first();

        if (!$nursing) {
            return;
        }

        DB::transaction(function () use ($nursing, $user) {
            if ($nursing->status === 'waiting') {
                $nursing->update([
                    'status'            => 'in_service',
                    'service_start_time' => now(),
                    'assigned_staff_id' => $user?->id ?? $nursing->assigned_staff_id,
                ]);
            }

            $this->completeService($nursing->fresh(), $user ?? auth()->user());
        });
    }

    /**
     * Release the consultation entry that belongs to the same visit.
     */
    protected function releaseConsultationForVisit(QueueEntry $nursingEntry): void
    {
        if (!$nursingEntry->check_in_id) {
            return;
        }

        QueueEntry::where('check_in_id', $nursingEntry->check_in_id)
            ->where('service_type', 'consultation')
            ->where('status', 'on_hold')
            ->get()
            ->each(function (QueueEntry $entry) {
                $entry->update([
                    'status'      => 'waiting',
                    'hold_reason' => null,
                    'held_at'     => null,
                ]);
            });
    }

    /**
     * Close the request records linked to a cancelled queue line, so the lab,
     * imaging, pharmacy or store worklist reflects the queue action. Completion
     * stays with each module's own flow (results, dispense, collection).
     */
    protected function cancelServiceLines(QueueEntry $queueEntry): void
    {
        $models = [
            'laboratory' => \App\Models\LabRequest::class,
            'pathology'  => \App\Models\LabRequest::class,
            'radiology'  => \App\Models\RadiologyRequest::class,
            'pharmacy'   => \App\Models\DrugRequest::class,
            'consumables' => \App\Models\ConsumableRequest::class,
            'procedure'  => \App\Models\ProcedureOrder::class,
        ];

        $modelClass = $models[$queueEntry->service_type] ?? null;
        if (!$modelClass) {
            return;
        }

        $modelClass::where('queue_entry_id', $queueEntry->id)
            ->whereIn('status', ['pending', 'Pending', 'Processing'])
            ->update(['status' => 'cancelled']);
    }

    /**
     * Call a patient from the queue (move to in_service).
     *
     * @param  QueueEntry  $queueEntry
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function callPatient(QueueEntry $queueEntry, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $staffMember) {
            // Ensure the entry is in waiting state
            if ($queueEntry->status !== 'waiting') {
                throw new \Exception("Cannot call patient: queue entry is not in waiting state (current: {$queueEntry->status})");
            }

            $queueEntry->update([
                'status' => 'in_service',
                'service_start_time' => now(),
                'assigned_staff_id' => $staffMember->id,
            ]);

            // Log the action
            Log::info("Patient called from queue", [
                'queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'service_type' => $queueEntry->service_type,
                'queue_number' => $queueEntry->queue_number,
                'called_by' => $staffMember->id,
            ]);

            return $queueEntry;
        });
    }

    /**
     * Put a patient on hold.
     *
     * @param  QueueEntry  $queueEntry
     * @param  string  $reason
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function holdPatient(QueueEntry $queueEntry, string $reason, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $reason, $staffMember) {
            if ($queueEntry->status === 'completed' || $queueEntry->status === 'cancelled') {
                throw new \Exception("Cannot put completed or cancelled queue entry on hold");
            }

            $queueEntry->update([
                'status' => 'on_hold',
                'hold_reason' => $reason,
                'held_at' => now(),
                'assigned_staff_id' => $staffMember->id,
            ]);

            Log::info("Patient put on hold", [
                'queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'service_type' => $queueEntry->service_type,
                'queue_number' => $queueEntry->queue_number,
                'hold_reason' => $reason,
                'held_by' => $staffMember->id,
            ]);

            return $queueEntry;
        });
    }

    /**
     * Release a patient from hold.
     *
     * @param  QueueEntry  $queueEntry
     * @param  string  $reason  (optional, null to just release)
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function releaseFromHold(QueueEntry $queueEntry, ?string $reason, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $reason, $staffMember) {
            if ($queueEntry->status !== 'on_hold') {
                throw new \Exception("Cannot release from hold: queue entry is not on hold (current: {$queueEntry->status})");
            }

            $queueEntry->update([
                'status' => 'waiting',
                'hold_reason' => $reason,
                'held_at' => null,
                'assigned_staff_id' => $staffMember->id,
            ]);

            Log::info("Patient released from hold", [
                'queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'service_type' => $queueEntry->service_type,
                'queue_number' => $queueEntry->queue_number,
                'released_by' => $staffMember->id,
            ]);

            return $queueEntry;
        });
    }

    /**
     * Complete a queue entry (service finished).
     *
     * @param  QueueEntry  $queueEntry
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function completeService(QueueEntry $queueEntry, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $staffMember) {
            if ($queueEntry->status !== 'in_service') {
                throw new \Exception("Cannot complete service: queue entry is not in service (current: {$queueEntry->status})");
            }

            $queueEntry->update([
                'status' => 'completed',
                'completion_time' => now(),
                'assigned_staff_id' => $staffMember->id,
            ]);

            // Finishing triage unlocks the consultation queue for this visit
            if ($queueEntry->service_type === 'nursing') {
                $this->releaseConsultationForVisit($queueEntry);
            }


            // Only the consultation completing closes the visit; a completed
            // nursing entry must not mark the check-in as charted.
            if ($queueEntry->service_type === 'consultation'
                && $queueEntry->appointment_id
                && $queueEntry->appointment?->checkIn) {
                $checkIn = $queueEntry->appointment->checkIn;
                if ($checkIn->status !== 'completed') {
                    $checkIn->update(['status' => 'completed', 'charted_at' => now()]);
                }
            }

            Log::info("Service completed", [
                'queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'service_type' => $queueEntry->service_type,
                'queue_number' => $queueEntry->queue_number,
                'completed_by' => $staffMember->id,
            ]);

            return $queueEntry;
        });
    }

    /**
     * Cancel a queue entry.
     *
     * @param  QueueEntry  $queueEntry
     * @param  string  $reason
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function cancelQueueEntry(QueueEntry $queueEntry, string $reason, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $reason, $staffMember) {
            if (in_array($queueEntry->status, ['completed', 'cancelled'])) {
                throw new \Exception("Cannot cancel queue entry: already in {$queueEntry->status} state");
            }

            $queueEntry->update([
                'status' => 'cancelled',
                'notes' => ($queueEntry->notes ?? '') . "\n---\nCancelled: {$reason}",
                'assigned_staff_id' => $staffMember->id,
            ]);

            $this->cancelServiceLines($queueEntry);

            Log::info("Queue entry cancelled", [
                'queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'service_type' => $queueEntry->service_type,
                'queue_number' => $queueEntry->queue_number,
                'cancelled_by' => $staffMember->id,
                'reason' => $reason,
            ]);

            return $queueEntry;
        });
    }

    /**
     * Redirect a patient to another department/service.
     *
     * @param  QueueEntry  $queueEntry
     * @param  string  $destinationDepartment
     * @param  string  $destinationServiceType
     * @param  User  $staffMember
     * @return QueueEntry
     */
    public function redirectPatient(QueueEntry $queueEntry, string $destinationDepartment, string $destinationServiceType, User $staffMember): QueueEntry
    {
        return DB::transaction(function () use ($queueEntry, $destinationDepartment, $destinationServiceType, $staffMember) {
            // Cancel the current queue entry and create a new one for the destination
            $queueEntry->update([
                'status' => 'cancelled',
                'notes' => $queueEntry->notes ?? '' . "\n---\nRedirected to {$destinationDepartment}",
            ]);

            // Create new queue entry for the destination
            $newEntry = $this->createQueueEntry(
                $queueEntry->patient_id,
                $queueEntry->appointment_id,
                $destinationServiceType,
                $destinationDepartment,
                $staffMember
            );

            // Preserve the original queue number if appropriate, or generate a new one
            // For now, generate a new queue number

            Log::info("Patient redirected between departments", [
                'original_queue_entry_id' => $queueEntry->id,
                'patient_id' => $queueEntry->patient_id,
                'from_service' => $queueEntry->service_type,
                'from_department' => $queueEntry->department?->name ?? 'null',
                'to_service' => $destinationServiceType,
                'to_department' => $destinationDepartment,
                'redirected_by' => $staffMember->id,
            ]);

            return $newEntry;
        });
    }

    /**
     * Get queue entries filtered and sorted for display.
     *
     * @param  string  $serviceType
     * @param  string  $status
     * @param  string  $priority
     * @param  \App\Models\Department  $department
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function getQueueEntries(string $serviceType = null, string $status = null, string $priority = null, $department = null)
    {
        $query = QueueEntry::with([
            'patient.user',
            'department',
            'assignedStaff',
            'checkIn.specialty',
            'appointment.specialty',
        ]);

        if ($serviceType && $serviceType !== 'all') {
            $query->where('service_type', $serviceType);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($priority) {
            $query->where('priority', $priority);
        }

        if ($department) {
            $query->where('department_id', $department->id);
        }

        // The waiting list is a today-only worklist; yesterday's unfinished
        // lines must not spill into the current day's queue.
        $query->whereDate('queue_entry_time', today());

        return $query->whereNotIn('status', ['completed', 'cancelled'])
            // priority is an enum; ordering by it sorts alphabetically, so rank explicitly
            ->orderByRaw("CASE priority
                WHEN 'emergency' THEN 4
                WHEN 'high' THEN 3
                WHEN 'normal' THEN 2
                WHEN 'low' THEN 1
                ELSE 0 END DESC")
            ->orderBy('queue_entry_time', 'asc')
            ->get();
    }

    /**
     * Get active waiting queue count for dashboard.
     *
     * @param  string  $serviceType
     * @param  \App\Models\Department  $department
     * @return int
     */
    public function getActiveWaitingCount(string $serviceType = null, $department = null): int
    {
        $query = QueueEntry::where('status', 'waiting');

        if ($serviceType) {
            $query->where('service_type', $serviceType);
        }

        if ($department) {
            $query->where('department_id', $department->id);
        }

        $query->whereDate('queue_entry_time', today());

        return $query->count();
    }

    /**
     * Check if patient has outstanding billing that would prevent queue entry.
     *
     * @param  int  $patientId
     * @return bool
     */
    public function hasOutstandingBilling(int $patientId): bool
    {
        $outstanding = \App\Models\Billing::where('payer_id', $patientId)
            ->where('status', 0) // 0 = unpaid
            ->exists();

        if ($outstanding) {
            // Check if it's a consultation fee that would block queue entry
            $consultationUnpaid = \App\Models\Billing::where('payer_id', $patientId)
                ->where('service', 'like', 'consultation:%')
                ->where('status', 0)
                ->exists();

            return $consultationUnpaid;
        }

        return false;
    }
}