<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\CarbonInterface;

/**
 * "Add to calendar" for an appointment: a Google Calendar link and an .ics
 * file that any other calendar app opens.
 */
final class CalendarLinks
{
    /**
     * A link that opens Google Calendar with the event filled in, ready to
     * save. Works for any Google account, with nothing to connect first.
     */
    public static function google(string $title, CarbonInterface $start, string $details = ''): string
    {
        $end = $start->copy()->addMinutes(AppointmentSlots::LENGTH);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            // No time zone on purpose: slots are the owner's wall-clock times
            // (11:30 means 11:30 where they are), so the calendar places them
            // in its own zone, as the booking connectors do.
            'dates' => $start->format('Ymd\THis').'/'.$end->format('Ymd\THis'),
            'details' => $details,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * The owner's link: the event titled with who is coming.
     */
    public static function forOwner(Appointment $appointment): string
    {
        $name = $appointment->guest_name ?? $appointment->visitor->name ?? __('Visitor');

        $details = collect([
            $appointment->guest_email ?? $appointment->visitor?->email,
            $appointment->guest_phone,
        ])->filter()->implode("\n");

        return self::google(self::title($appointment, $name), $appointment->scheduled_at, $details);
    }

    /**
     * The booker's link: the event titled with whom they are meeting.
     */
    public static function forBooker(Appointment $appointment): string
    {
        return self::google(
            self::title($appointment, $appointment->profile->name),
            $appointment->scheduled_at,
        );
    }

    /**
     * An iCalendar file for the booker's own calendar app.
     */
    public static function ics(Appointment $appointment): string
    {
        // Floating times, for the same reason as the Google link.
        $start = $appointment->scheduled_at->copy();
        $end = $start->copy()->addMinutes(AppointmentSlots::LENGTH);
        $escape = fn (string $text): string => addcslashes($text, ",;\\\n");

        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.$escape((string) config('app.name')).'//Appointments//EN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            // Stable per booking, so a moved appointment replaces the old
            // event instead of adding a second one.
            'UID:appointment-'.$appointment->id.'@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'),
            'SEQUENCE:'.$appointment->updated_at?->getTimestamp(),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis'),
            'DTEND:'.$end->format('Ymd\THis'),
            'SUMMARY:'.$escape(self::title($appointment, $appointment->profile->name)),
            $appointment->status === 'cancelled' ? 'STATUS:CANCELLED' : 'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }

    /**
     * "Haircut with Layla", or "Appointment with Layla" when no service was
     * chosen.
     */
    private static function title(Appointment $appointment, string $with): string
    {
        return $appointment->service_name === null
            ? __('Appointment with :name', ['name' => $with])
            : __(':service with :name', ['service' => $appointment->service_name, 'name' => $with]);
    }
}
