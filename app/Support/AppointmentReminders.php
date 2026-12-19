<?php

namespace App\Support;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Reminding bookers of confirmed appointments: the scheduler's two automatic
 * reminders, and the one an owner sends by hand.
 *
 * Times are compared on each owner's own clock (Profile::localNow), as
 * scheduled_at is their wall-clock time.
 */
final class AppointmentReminders
{
    /** The day-before reminder goes out once the appointment is this close. */
    public const DAY_HOURS = 24;

    /** The "starting soon" reminder goes out once it is this close. */
    public const SOON_MINUTES = 60;

    /**
     * Send every reminder that has come due. Returns how many went out.
     *
     * Owners can be anywhere, and each appointment is due by its own owner's
     * clock, so the database narrows it to the next day and a half (wide
     * enough for any zone) and each appointment is then judged on its own.
     */
    public static function sendDue(): int
    {
        $sent = 0;
        $server = CarbonImmutable::now();

        Appointment::query()
            ->with(['profile', 'visitor'])
            ->where('status', 'confirmed')
            ->where(fn (Builder $query) => $query->whereNull('reminded_at')->orWhereNull('reminded_soon_at'))
            ->whereBetween('scheduled_at', [$server->subHours(15), $server->addHours(self::DAY_HOURS + 15)])
            ->orderBy('scheduled_at')
            ->each(function (Appointment $appointment) use (&$sent): void {
                $kind = self::due($appointment);

                if ($kind === null || ! self::send($appointment, $kind)) {
                    return;
                }

                // The soon reminder stands in for a day-before one that never
                // went out, so a late booking is not reminded twice.
                $appointment->forceFill($kind === AppointmentReminder::SOON
                    ? ['reminded_soon_at' => now(), 'reminded_at' => $appointment->reminded_at ?? now()]
                    : ['reminded_at' => now()])->save();
                $sent++;
            });

        return $sent;
    }

    /**
     * Which reminder, if any, an appointment is due on its owner's clock.
     */
    public static function due(Appointment $appointment): ?string
    {
        $now = $appointment->localNow();
        $at = $appointment->scheduled_at;

        if (! $at->greaterThan($now)) {
            return null;
        }

        if ($appointment->reminded_soon_at === null && $at->lessThanOrEqualTo($now->addMinutes(self::SOON_MINUTES))) {
            return AppointmentReminder::SOON;
        }

        if ($appointment->reminded_at === null
            && $at->greaterThan($now->addMinutes(self::SOON_MINUTES))
            && $at->lessThanOrEqualTo($now->addHours(self::DAY_HOURS))) {
            return AppointmentReminder::DAY;
        }

        return null;
    }

    /**
     * Email the booker a reminder in the language they booked in.
     *
     * A failed mail is logged rather than thrown, so one bad address cannot
     * stop the rest; the scheduler tries again on its next run.
     */
    public static function send(Appointment $appointment, string $kind): bool
    {
        $appointment->loadMissing(['profile', 'visitor']);
        $email = $appointment->bookerEmail();

        if ($email === null) {
            return false;
        }

        $locale = Locales::supports($appointment->locale) ? $appointment->locale : Locales::siteDefault();

        try {
            Notification::route('mail', $email)
                ->notify((new AppointmentReminder($appointment, $kind))->locale($locale));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
