<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Support\CalendarLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The mail a booker gets when the card owner confirms, moves or cancels
 * their appointment.
 */
class AppointmentUpdated extends Notification
{
    use Queueable;

    public const CONFIRMED = 'confirmed';

    public const RESCHEDULED = 'rescheduled';

    public const CANCELLED = 'cancelled';

    public function __construct(
        private readonly Appointment $appointment,
        public readonly string $change,
    ) {}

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
        $owner = $appointment->profile->name;
        $when = [
            'name' => $owner,
            'date' => $appointment->scheduled_at->translatedFormat(__('l, F j, Y')),
            'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
        ];
        $guest = $appointment->guest_name ?? $appointment->visitor?->name;

        $message = (new MailMessage)
            ->greeting($guest === null ? __('Hello!') : __('Hello :name!', ['name' => $guest]));

        if ($this->change === self::CANCELLED) {
            return $message
                ->subject(__('Your appointment with :name was cancelled', ['name' => $owner]))
                ->line(__('Your appointment with :name on :date at :time has been cancelled.', $when))
                ->line(__('You are welcome to book another time.'));
        }

        $message = $this->change === self::RESCHEDULED
            ? $message
                ->subject(__('Your appointment with :name has a new time', ['name' => $owner]))
                ->line(__(':name has moved your appointment to :date at :time.', $when))
            : $message
                ->subject(__('Your appointment with :name is confirmed', ['name' => $owner]))
                ->line(__(':name has confirmed your appointment on :date at :time.', $when));

        if ($appointment->service_name !== null) {
            $message = $message->line(__('Service: :service', ['service' => $appointment->service_name]));
        }

        return $message
            ->action(__('Add to Google Calendar'), CalendarLinks::forBooker($appointment))
            ->line(__('The attached file adds it to any other calendar app.'))
            ->line(__('We will remind you the day before. Can no longer make it? [View or cancel your booking](:url).', [
                'url' => $appointment->manageUrl(),
            ]))
            ->attachData(CalendarLinks::ics($appointment), 'appointment.ics', [
                'mime' => 'text/calendar; charset=utf-8',
            ]);
    }
}
