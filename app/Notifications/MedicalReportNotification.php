<?php

namespace App\Notifications;

use App\Models\PatientMedicalReport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MedicalReportNotification extends Notification
{
    use Queueable;

    public const NEW_REQUEST = 'new_request';
    public const FINDINGS_ADDED = 'findings_added';
    public const APPROVED = 'approved';
    public const CANCELLED = 'cancelled';

    public function __construct(
        public PatientMedicalReport $report,
        public string $event,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'patient_medical_report_id' => $this->report->id,
            'bill_ref' => $this->report->bill_ref,
            'patient_id' => $this->report->patient_id,
            'status' => $this->report->status,
            'message' => $this->message(),
            'url' => route('app.medical-reports.show', $this->report->id),
        ];
    }

    public function getSubject(): string
    {
        return match ($this->event) {
            self::NEW_REQUEST => 'New Medical Report Request',
            self::FINDINGS_ADDED => 'Medical Report Awaiting Approval',
            self::APPROVED => 'Medical Report Approved',
            self::CANCELLED => 'Medical Report Cancelled',
            default => 'Medical Report Update',
        };
    }

    private function message(): string
    {
        $patient = $this->report->patient?->user?->FullName() ?? 'Unknown patient';

        return match ($this->event) {
            self::NEW_REQUEST => "New medical report requested for {$patient}.",
            self::FINDINGS_ADDED => "Findings entered for {$patient} and awaiting approval.",
            self::APPROVED => "Medical report for {$patient} has been approved.",
            self::CANCELLED => "Medical report for {$patient} has been cancelled.",
            default => 'Medical report update received.',
        };
    }
}
