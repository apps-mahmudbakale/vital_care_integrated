<?php

namespace App\Notifications;

use App\Models\DrugRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PharmacyNotification extends Notification
{
    use Queueable;

    // Event types
    const NEW_PRESCRIPTION = 'new_prescription';
    const READY_FOR_COLLECTION = 'ready_for_collection';
    const DISPENSED = 'dispensed';
    const COLLECTED = 'collected';
    const CANCELLED = 'cancelled';

    public function __construct(
        public DrugRequest $drugRequest,
        public string $event,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'drug_request_id' => $this->drugRequest->id,
            'bill_ref' => $this->drugRequest->bill_ref,
            'patient_id' => $this->drugRequest->patient_id,
            'status' => $this->drugRequest->status,
            'message' => $this->message(),
            'url' => route('app.drug-requests.show', $this->drugRequest->id),
        ];
    }

    private function message(): string
    {
        return match($this->event) {
            self::NEW_PRESCRIPTION => 'New pharmacy prescription request received for patient ' . ($this->drugRequest->patient?->user?->FullName() ?? 'Unknown') . '.',
            self::READY_FOR_COLLECTION => 'Prescription for patient ' . ($this->drugRequest->patient?->user?->FullName() ?? 'Unknown') . ' is ready for collection.',
            self::DISPENSED => 'Prescription for patient ' . ($this->drugRequest->patient?->user?->FullName() ?? 'Unknown') . ' has been dispensed.',
            self::COLLECTED => 'Prescription for patient ' . ($this->drugRequest->patient?->user?->FullName() ?? 'Unknown') . ' has been collected.',
            self::CANCELLED => 'Prescription for patient ' . ($this->drugRequest->patient?->user?->FullName() ?? 'Unknown') . ' has been cancelled.',
            default => 'Pharmacy prescription update received.',
        };
    }

    public function getSubject(): string
    {
        return match($this->event) {
            self::NEW_PRESCRIPTION => 'New Prescription Request',
            self::READY_FOR_COLLECTION => 'Prescription Ready for Collection',
            self::DISPENSED => 'Prescription Dispensed',
            self::COLLECTED => 'Prescription Collected',
            self::CANCELLED => 'Prescription Cancelled',
            default => 'Pharmacy Update',
        };
    }
}
