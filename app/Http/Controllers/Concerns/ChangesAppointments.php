<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use App\Notifications\AppointmentUpdated;
use App\Support\AppointmentReminders;
use App\Support\Locales;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Acting on a booking: shared by a card owner's own inbox and the team
 * bookings a company admin sees. Callers check access first.
 */
trait ChangesAppointments
{
    /**
     * Confirm, cancel or complete a booking, or move it to another time.
     *
     * Confirming, moving and cancelling each email the booker; completing is
     * bookkeeping and does not.
     */
    protected function changeAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required_without:date', 'nullable', 'in:confirmed,cancelled,completed'],
            'date' => ['required_with:time', 'nullable', 'date_format:Y-m-d'],
            'time' => ['required_with:date', 'nullable', 'date_format:H:i'],
        ]);

        if (filled($validated['date'] ?? null)) {
            return $this->reschedule($appointment, $validated['date'], $validated['time']);
        }

        $status = $validated['status'];
        $changed = $appointment->status !== $status;

        $appointment->forceFill(['status' => $status])->save();

        $emailed = $changed && in_array($status, ['confirmed', 'cancelled'], true)
            && $this->emailBooker($appointment, $status === 'confirmed'
                ? AppointmentUpdated::CONFIRMED
                : AppointmentUpdated::CANCELLED);

        return back()->with('status', $this->outcome(
            match ($status) {
                'confirmed' => __('Appointment confirmed.'),
                'cancelled' => __('Appointment cancelled.'),
                default => __('Appointment marked as completed.'),
            },
            $emailed ? $appointment : null,
        ));
    }

    /**
     * Email the booker a reminder now, on top of the automatic ones.
     */
    protected function sendReminder(Appointment $appointment): RedirectResponse
    {
        if ($appointment->status !== 'confirmed' || $appointment->isPast()) {
            return back()->with('error', __('Only upcoming confirmed appointments can be reminded.'));
        }

        if ($appointment->bookerEmail() === null) {
            return back()->with('error', __('This booking has no email address to remind.'));
        }

        if (! AppointmentReminders::send($appointment, AppointmentReminder::MANUAL)) {
            return back()->with('error', __('The reminder could not be sent. Please try again later.'));
        }

        return back()->with('status', __('Reminder sent to :email.', ['email' => $appointment->bookerEmail()]));
    }

    /**
     * Move a booking to a new time. The owner picks it, so that also counts
     * as confirming it.
     */
    private function reschedule(Appointment $appointment, string $date, string $time): RedirectResponse
    {
        $moment = CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time)->startOfMinute();

        if (! $moment->greaterThan($appointment->localNow())) {
            throw ValidationException::withMessages([
                'date' => __('Choose a time in the future.'),
            ]);
        }

        $clash = Appointment::where('profile_id', $appointment->profile_id)
            ->where('scheduled_at', $moment)
            ->whereKeyNot($appointment->getKey())
            ->exists();

        if ($clash) {
            throw ValidationException::withMessages([
                'time' => __('You already have an appointment at that time.'),
            ]);
        }

        if ($moment->equalTo($appointment->scheduled_at)) {
            return back();
        }

        // A new time deserves its own reminders.
        $appointment->forceFill([
            'scheduled_at' => $moment,
            'status' => 'confirmed',
            'reminded_at' => null,
            'reminded_soon_at' => null,
        ])->save();

        $emailed = $this->emailBooker($appointment, AppointmentUpdated::RESCHEDULED);

        return back()->with('status', $this->outcome(__('Appointment moved.'), $emailed ? $appointment : null));
    }

    /**
     * Tell the booker what changed, in the language they booked in.
     *
     * A mail server being down must not undo the owner's change, so a failure
     * is logged and reported back rather than thrown.
     */
    private function emailBooker(Appointment $appointment, string $change): bool
    {
        $appointment->loadMissing(['profile', 'visitor']);
        $email = $appointment->guest_email ?? $appointment->visitor?->email;

        if ($email === null) {
            return false;
        }

        $locale = Locales::supports($appointment->locale) ? $appointment->locale : Locales::siteDefault();

        try {
            Notification::route('mail', $email)
                ->notify((new AppointmentUpdated($appointment, $change))->locale($locale));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }

    /**
     * The flash message: what happened, and who was told.
     */
    private function outcome(string $done, ?Appointment $emailed): string
    {
        if ($emailed === null) {
            return $done;
        }

        return $done.' '.__('An email was sent to :email.', [
            'email' => $emailed->guest_email ?? $emailed->visitor?->email,
        ]);
    }
}
