<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Support\CalendarLinks;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Don't forget": the mail a booker gets the day before a confirmed
 * appointment, again shortly before it, and whenever the owner sends one.
 */
class AppointmentReminder extends Notification
{
    use Queueable;

    /** The day before. */
    public const DAY = 'day';

    /** Within the hour. */
    public const SOON = 'soon';

    /** Sent by hand from the bookings list. */
    public const MANUAL = 'manual';

    public function __construct(
        private readonly Appointment $appointment,
        public readonly string $kind,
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
            ->subject($this->kind === self::SOON
                ? __('Starting soon: your appointment with :name at :time', $when)
                : __('Reminder: your appointment with :name on :date', $when))
            ->greeting($guest === null ? __('Hello!') : __('Hello :name!', ['name' => $guest]))
            ->line($this->kind === self::SOON
                ? __('Your appointment with :name starts soon, at :time today.', $when)
                : __('This is a reminder of your appointment with :name on :date at :time.', $when));

        if ($appointment->service_name !== null) {
            $message = $message->line(__('Service: :service', ['service' => $appointment->service_name]));
        }

        return $message
            ->action(__('Add to Google Calendar'), CalendarLinks::forBooker($appointment))
            ->line(__('Can no longer make it? [View or cancel your booking](:url) so the time can go to someone else.', [
                'url' => $appointment->manageUrl(),
            ]));
    }
}
