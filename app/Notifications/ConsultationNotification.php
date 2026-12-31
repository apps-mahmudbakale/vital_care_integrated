<?php

namespace App\Notifications;

use App\Models\OnlineConsultation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConsultationNotification extends Notification
{
    use Queueable;

    // Event types
    const ACCEPTED  = 'accepted';
    const DECLINED  = 'declined';
    const STARTED   = 'started';
    const COMPLETED = 'completed';
    const REQUESTED = 'requested';

    public function __construct(
        public OnlineConsultation $consultation,
        public string $event,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->subject();
        $line    = $this->line();
        $url     = $this->actionUrl($notifiable);
        $label   = $this->actionLabel();

        return (new MailMessage)
            ->subject($subject . ' — ' . config('app.name'))
            ->greeting('Hello ' . $notifiable->firstname . ',')
            ->line($line)
            ->line('**Subject:** ' . $this->consultation->subject)
            ->action($label, $url)
            ->line('Thank you for using ' . config('app.name') . '.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event'           => $this->event,
            'consultation_id' => $this->consultation->id,
            'subject'         => $this->consultation->subject,
            'message'         => $this->line(),
            'url'             => $this->actionUrl($notifiable),
        ];
    }

    private function subject(): string
    {
        return match($this->event) {
            self::ACCEPTED  => 'Consultation Accepted',
            self::DECLINED  => 'Consultation Declined',
            self::STARTED   => 'Consultation Room is Live',
            self::COMPLETED => 'Consultation Completed',
            self::REQUESTED => 'New Consultation Request',
            default         => 'Consultation Update',
        };
    }

    private function line(): string
    {
        $doctor  = $this->consultation->doctor?->firstname . ' ' . $this->consultation->doctor?->lastname;
        $patient = $this->consultation->patient?->user?->firstname . ' ' . $this->consultation->patient?->user?->lastname;

        return match($this->event) {
            self::ACCEPTED  => "Dr. {$doctor} has accepted your consultation request. The meeting room is ready.",
            self::DECLINED  => "Dr. {$doctor} has declined your consultation request.",
            self::STARTED   => "The consultation room is now live. Join now to connect.",
            self::COMPLETED => "Your consultation has been marked as completed.",
            self::REQUESTED => "Patient {$patient} has requested an online consultation with you.",
            default         => "Your consultation has been updated.",
        };
    }

    private function actionUrl(object $notifiable): string
    {
        // Patient gets patient portal URL, staff get app URL
        if ($notifiable->hasRole('patient')) {
            return url('/patient/consultations');
        }
        return url('/app/online-consultations/' . $this->consultation->id);
    }

    private function actionLabel(): string
    {
        return match($this->event) {
            self::STARTED   => 'Join Consultation',
            self::REQUESTED => 'View Request',
            default         => 'View Consultation',
        };
    }
}
