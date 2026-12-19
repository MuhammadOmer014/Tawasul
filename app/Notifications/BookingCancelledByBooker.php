<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a card owner that someone called off their booking, so the time is
 * free again.
 */
class BookingCancelledByBooker extends Notification
{
    use Queueable;

    public function __construct(private readonly Appointment $appointment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment;
        $details = [
            'guest' => $appointment->guest_name ?? $appointment->visitor->name ?? __('Visitor'),
            'date' => $appointment->scheduled_at->translatedFormat(__('l, F j, Y')),
            'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
        ];

        $message = (new MailMessage)
            ->subject(__(':guest cancelled their appointment', $details))
            ->line(__(':guest cancelled their appointment on :date at :time. The time is free to book again.', $details));

        if ($appointment->service_name !== null) {
            $message = $message->line(__('Service: :service', ['service' => $appointment->service_name]));
        }

        return $message->action(__('View appointments'), route('owner.appointments.index'));
    }
}
