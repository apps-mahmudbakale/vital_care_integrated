<?php

namespace App\Http\Controllers\Queue;

use App\Http\Controllers\Controller;
use App\Services\Billing\BillingService;
use App\Services\QueueService;
use App\Models\QueueEntry;
use App\Models\Patient;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Exception;

class QueueController extends Controller
{
    protected $queueService;

    public function __construct()
    {
        $this->queueService = new QueueService();
    }

    /**
     * Display the waiting list view.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        abort_unless(Auth::check() && Auth::user()->can('view-queue'), 403);

        $serviceType = request('service_type', 'all');
        $status = request('status', 'waiting');
        $priority = request('priority', '');
        $departmentId = request('department_id', '');

        $queueEntries = $this->queueService->getQueueEntries(
            $serviceType,
            $status,
            $priority,
            $departmentId ? Department::find($departmentId) : null
        );

        $departments = Department::orderBy('name')->get();

        // Paid consultations get a direct link to the charting screen so the
        // doctor does not have to hunt through the patient profile first.
        $chartUrls = [];
        foreach ($queueEntries as $entry) {
            $chartUrl = $this->consultationChartUrl($entry);
            if ($chartUrl) {
                $chartUrls[$entry->id] = $chartUrl;
            }
        }

        return view('livewire.queue.waiting-list', [
            'queueEntries' => $queueEntries,
            'serviceType' => $serviceType,
            'status' => $status,
            'priority' => $priority,
            'departmentId' => $departmentId,
            'departments' => $departments,
            'chartUrls' => $chartUrls,
        ]);
    }

    /**
     * Direct chart URL for a consultation line whose fee is settled.
     */
    private function consultationChartUrl(QueueEntry $entry): ?string
    {
        if ($entry->service_type !== 'consultation' || !$entry->appointment_id) {
            return null;
        }

        if (!app(BillingService::class)->consultationPaidForAppointment($entry->appointment_id)) {
            return null;
        }

        $checkIn = $entry->checkIn ?: $entry->appointment?->checkIn;

        return $checkIn ? route('app.checkins.complaint', $checkIn) : null;
    }

    /**
     * Get queue entries for AJAX/dataTables usage.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function entries()
    {
        abort_unless(Auth::check() && Auth::user()->can('view-queue'), 403);

        $serviceType = request('service_type', 'all');
        $status = request('status', 'waiting');
        $priority = request('priority', '');
        $departmentId = request('department_id', '');

        $queueEntries = $this->queueService->getQueueEntries(
            $serviceType,
            $status,
            $priority,
            $departmentId ? Department::find($departmentId) : null
        );

        return response()->json([
            'success' => true,
            'data' => $queueEntries,
        ]);
    }

    /**
     * Check in a patient and add to queue.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $request->validate([
            'patient_id' => 'required|integer|exists:patients,id',
            'appointment_id' => 'nullable|integer|exists:appointments,id',
            'service_type' => 'required|string|in:' . implode(',', QueueService::SERVICE_TYPES),
            'department' => 'required|string',
        ]);

        $patientId = $request->patient_id;
        $appointmentId = $request->appointment_id;
        $serviceType = $request->service_type;
        $departmentName = $request->department;

        // Check for outstanding billing that might block queue entry
        $billingService = $this->queueService;
        if ($billingService->hasOutstandingBilling($patientId)) {
            return response()->json([
                'success' => false,
                'error' => 'Patient has outstanding consultation fees that must be paid before entering the queue.',
            ], 422);
        }

        $user = Auth::user();
        $queueEntry = $this->queueService->checkInAndQueue(
            $patientId,
            $appointmentId,
            $serviceType,
            $departmentName,
            $user
        );

        return response()->json([
            'success' => true,
            'queue_entry' => [
                'id' => $queueEntry->id,
                'queue_number' => $queueEntry->queue_number,
                'patient_name' => $queueEntry->patient->user?->FullName(),
                'service_type' => ucfirst($queueEntry->service_type),
                'status' => $queueEntry->status,
                'priority' => $queueEntry->priority,
            ],
            'message' => 'Patient checked in and added to queue successfully.',
        ]);
    }

    /**
     * Open the screen where a waited-on patient is attended.
     */
    public function attend($entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $queueEntry = QueueEntry::findOrFail($entryId);

        if ($queueEntry->status === 'waiting') {
            $this->queueService->callPatient($queueEntry, Auth::user());
        }

        return response()->json([
            'success' => true,
            'redirect' => $this->queueService->attendUrl($queueEntry->fresh()),
        ]);
    }

    /**
     * Call a patient from the queue.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function call(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->callPatient($queueEntry, Auth::user());

            return response()->json([
                'success' => true,
                'message' => "Patient {$entry->patient->user?->FullName()} called from queue ({$entry->queue_number}).",
                'status' => $entry->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Put a patient on hold.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function hold(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $request->validate([
            'reason' => 'required|string|min:3',
        ]);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->holdPatient($queueEntry, $request->reason, Auth::user());

            return response()->json([
                'success' => true,
                'message' => "Patient {$entry->patient->user?->FullName()} put on hold ({$entry->queue_number}).",
                'status' => $entry->status,
                'hold_reason' => $entry->hold_reason,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Release a patient from hold.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function release(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->releaseFromHold($queueEntry, null, Auth::user());

            return response()->json([
                'success' => true,
                'message' => "Patient {$entry->patient->user?->FullName()} released from hold ({$entry->queue_number}).",
                'status' => $entry->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Complete a service for a patient.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function complete(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->completeService($queueEntry, Auth::user());

            return response()->json([
                'success' => true,
                'message' => "Service completed for {$entry->patient->user?->FullName()} ({$entry->queue_number}).",
                'status' => $entry->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel a queue entry.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancel(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $request->validate([
            'reason' => 'required|string|min:3',
        ]);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->cancelQueueEntry($queueEntry, $request->reason, Auth::user());

            return response()->json([
                'success' => true,
                'message' => "Queue entry cancelled for {$entry->patient->user?->FullName()} ({$entry->queue_number}).",
                'status' => $entry->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Redirect a patient to another department.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $entryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function redirect(Request $request, $entryId)
    {
        abort_unless(Auth::check() && Auth::user()->can('manage-queue'), 403);

        $request->validate([
            'destination_department' => 'required|string',
            'destination_service_type' => 'required|string|in:' . implode(',', QueueService::SERVICE_TYPES),
        ]);

        $queueEntry = QueueEntry::findOrFail($entryId);

        try {
            $entry = $this->queueService->redirectPatient(
                $queueEntry,
                $request->destination_department,
                $request->destination_service_type,
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => "Patient {$entry->patient->user?->FullName()} redirected to {$request->destination_department}.",
                'new_queue_number' => $entry->queue_number,
                'new_status' => $entry->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}