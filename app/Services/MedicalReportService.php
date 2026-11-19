<?php

namespace App\Services;

use App\Models\Billing;
use App\Models\MedicalReportCatalog;
use App\Models\MedicalReportNote;
use App\Models\Patient;
use App\Models\PatientMedicalReport;
use App\Models\QueueEntry;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Models\User;
use App\Notifications\MedicalReportNotification;
use App\Services\Billing\BillingService;
use App\Support\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Single transaction boundary for the medical report workflow.
 *
 * State transitions, billing, queue updates and notifications all happen here
 * rather than in model save() hooks, so a cancelled report can never leave an
 * open queue line or a live charge behind.
 */
class MedicalReportService
{
    public function __construct(
        private BillingService $billing,
        private QueueService $queue,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PatientMedicalReport
    {
        $patient = Patient::withoutGlobalScopes()->findOrFail($data['patient_id']);
        $catalog = MedicalReportCatalog::withoutGlobalScopes()->findOrFail($data['report_id']);

        $this->assertSameBranch($patient, $catalog);

        if (!$catalog->active) {
            throw new InvalidArgumentException('This medical report is not active.');
        }

        $branchId = $data['branch_id'] ?? $patient->branch_id ?? session('active_branch_id');
        $billRef = $this->generateBillRef();

        $report = DB::transaction(function () use ($patient, $catalog, $branchId, $billRef) {
            $report = PatientMedicalReport::create([
                'patient_id' => $patient->id,
                'report_id' => $catalog->id,
                'status' => PatientMedicalReport::STATUS_PENDING,
                'created_by_id' => auth()->id(),
                'bill_ref' => $billRef,
                'branch_id' => $branchId,
            ]);

            $this->chargeFor($report, $catalog, $patient, $billRef, $branchId);
            $this->enqueue($report);
            $this->notify($report, MedicalReportNotification::NEW_REQUEST);

            return $report;
        });

        return $report->load(['patient.user', 'catalog', 'bills', 'queueEntry']);
    }

    /**
     * Add an ordinary (non-transitioning) note to a report.
     */
    public function addNote(PatientMedicalReport $report, string $body): MedicalReportNote
    {
        $this->assertSameBranch($report);

        if (in_array($report->status, [
            PatientMedicalReport::STATUS_APPROVED,
            PatientMedicalReport::STATUS_CANCELLED,
        ], true)) {
            throw new InvalidArgumentException('Notes cannot be added to a closed medical report.');
        }

        $clean = RichTextSanitizer::clean($body);

        if ($clean === null) {
            throw new InvalidArgumentException('A note is required.');
        }

        return $this->storeNote($report, $clean, PatientMedicalReport::NOTE_GENERAL);
    }

    /**
     * Record findings (rich text) and move the report to awaiting approval.
     */
    public function addFindings(PatientMedicalReport $report, string $body): PatientMedicalReport
    {
        $report->assertTransitionTo(PatientMedicalReport::STATUS_UNAPPROVED);

        $clean = RichTextSanitizer::clean($body);

        if ($clean === null) {
            throw new InvalidArgumentException('Findings are required.');
        }

        $this->storeNote($report, $clean, PatientMedicalReport::NOTE_FINDINGS);

        $report->update(['status' => PatientMedicalReport::STATUS_UNAPPROVED]);
        $this->notify($report, MedicalReportNotification::FINDINGS_ADDED);

        return $report->fresh()->load(['notes.user', 'patient.user', 'catalog']);
    }

    public function approve(PatientMedicalReport $report): PatientMedicalReport
    {
        $this->assertSameBranch($report);
        $report->assertTransitionTo(PatientMedicalReport::STATUS_APPROVED);

        DB::transaction(function () use ($report) {
            $report->update([
                'status' => PatientMedicalReport::STATUS_APPROVED,
                'approved_by_id' => auth()->id(),
                'approved_at' => now(),
            ]);

            $this->closeQueue($report);
            $this->notify($report, MedicalReportNotification::APPROVED);
        });

        return $report->fresh()->load(['notes.user', 'patient.user', 'catalog', 'approvedBy']);
    }

    public function cancel(PatientMedicalReport $report): PatientMedicalReport
    {
        $this->assertSameBranch($report);
        $report->assertTransitionTo(PatientMedicalReport::STATUS_CANCELLED);

        DB::transaction(function () use ($report) {
            $report->update([
                'status' => PatientMedicalReport::STATUS_CANCELLED,
                'cancelled_by_id' => auth()->id(),
                'cancelled_at' => now(),
            ]);

            $this->voidBills($report);
            $this->cancelQueue($report);
            $this->notify($report, MedicalReportNotification::CANCELLED);
        });

        return $report->fresh()->load(['notes.user', 'patient.user', 'catalog', 'bills']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveCatalog(array $data, ?MedicalReportCatalog $catalog = null): MedicalReportCatalog
    {
        if ($catalog) {
            $this->assertSameBranch($catalog);
            $catalog->update($data);
        } else {
            $catalog = MedicalReportCatalog::create($data);
        }

        $this->syncTariff($catalog->fresh());

        return $catalog->fresh();
    }

    private function storeNote(
        PatientMedicalReport $report,
        string $clean,
        string $type
    ): MedicalReportNote {
        return DB::transaction(function () use ($report, $clean, $type) {
            $note = $report->notes()->create([
                'user_id' => auth()->id(),
                'body' => $clean,
                'type' => $type,
            ]);

            $report->update([
                'note' => $clean,
                'add_note_by_id' => auth()->id(),
                'add_note_at' => now(),
            ]);

            return $note;
        });
    }

    private function chargeFor(
        PatientMedicalReport $report,
        MedicalReportCatalog $catalog,
        Patient $patient,
        string $billRef,
        ?int $branchId
    ): void {
        $item = $this->syncTariff($catalog);

        $charge = $this->billing->createCharge(
            $item,
            'medicalreport',
            $billRef,
            $patient,
            1,
            ['branch_id' => $branchId, 'label' => $catalog->name]
        );

        $charge->update(['patient_medical_report_id' => $report->id]);
    }

    /**
     * Keep the catalog's service-item tariff aligned with its configured price.
     */
    private function syncTariff(MedicalReportCatalog $catalog): ServiceItem
    {
        $item = ServiceItem::firstOrCreate(
            [
                'serviceable_type' => $catalog->getMorphClass(),
                'serviceable_id' => $catalog->id,
            ],
            ['description' => $catalog->name, 'category' => 'medicalreport']
        );

        if ($item->description !== $catalog->name) {
            $item->update(['description' => $catalog->name]);
        }

        $plan = $this->billing->defaultPlan();

        if ($plan) {
            ServiceItemCost::updateOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $plan->id],
                [
                    'price' => $catalog->price,
                    'co_pay' => 100,
                    'is_covered' => true,
                ]
            );
        }

        if ($catalog->service_item_id !== $item->id) {
            $catalog->update(['service_item_id' => $item->id]);
        }

        return $item;
    }

    private function enqueue(PatientMedicalReport $report): void
    {
        if (!auth()->user()) {
            return;
        }

        $this->queue->queueServiceRequest($report, 'medical_report', 'bill_ref', auth()->user());
    }

    private function closeQueue(PatientMedicalReport $report): void
    {
        $user = auth()->user();

        if (!$user || !$report->queue_entry_id) {
            return;
        }

        $entry = QueueEntry::find($report->queue_entry_id);

        if (!$entry || in_array($entry->status, ['completed', 'cancelled'], true)) {
            return;
        }

        try {
            if ($entry->status !== 'in_service') {
                $this->queue->callPatient($entry, $user);
            }

            $this->queue->completeService($entry->fresh(), $user);
        } catch (\Exception $exception) {
            // A stale queue line must not prevent a clinician approving a report.
            report($exception);
        }
    }

    private function cancelQueue(PatientMedicalReport $report): void
    {
        $user = auth()->user();

        if (!$user || !$report->queue_entry_id) {
            return;
        }

        $entry = QueueEntry::find($report->queue_entry_id);

        if (!$entry || in_array($entry->status, ['completed', 'cancelled'], true)) {
            return;
        }

        try {
            $this->queue->cancelQueueEntry($entry, 'Medical report cancelled', $user);
        } catch (\Exception $exception) {
            report($exception);
        }
    }

    private function voidBills(PatientMedicalReport $report): void
    {
        Billing::withoutGlobalScopes()
            ->where('patient_medical_report_id', $report->id)
            ->orWhere('bill_ref', $report->bill_ref)
            ->get()
            ->each(fn (Billing $billing) => $this->billing->void($billing));
    }

    private function notify(PatientMedicalReport $report, string $event): void
    {
        $recipients = User::permission('approve-medical-report')->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new MedicalReportNotification($report, $event));
        }
    }

    /**
     * Reject records belonging to a different active branch. Null branch ids
     * are global catalog entries and are always allowed.
     */
    private function assertSameBranch(Model ...$models): void
    {
        $branchId = session('active_branch_id');

        if (!$branchId || auth()->user()?->hasRole('super-admin')) {
            return;
        }

        foreach ($models as $model) {
            if ($model->branch_id !== null && (int) $model->branch_id !== (int) $branchId) {
                throw new InvalidArgumentException('This record belongs to a different branch.');
            }
        }
    }

    private function generateBillRef(): string
    {
        do {
            $reference = 'MED-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (
            Billing::where('bill_ref', $reference)->exists()
            || PatientMedicalReport::withoutGlobalScopes()->where('bill_ref', $reference)->exists()
        );

        return $reference;
    }
}
