<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Notifications\BookingCancelledByBooker;
use App\Support\CalendarLinks;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Response as InertiaResponse;

/**
 * The booker's side of an appointment: what they booked, where it stands,
 * and a way to call it off.
 *
 * Two ways in. A signed-in visitor sees everything they booked with their
 * account. Anyone else follows the signed link in their emails to the one
 * booking it names, so a guest booking needs no account either.
 */
class MyBookingController extends Controller
{
    /**
     * Everything the signed-in visitor has booked, soonest first.
     */
    public function index(Request $request): InertiaResponse
    {
        $visitor = $request->user('visitor');

        $appointments = $visitor === null ? collect() : Appointment::query()
            ->with(['profile', 'visitor'])
            ->where('visitor_id', $visitor->id)
            ->orderByDesc('scheduled_at')
            ->limit(200)
            ->get();

        // Each judged on its own owner's clock.
        [$upcoming, $past] = $appointments->partition(
            fn (Appointment $appointment): bool => ! $appointment->isPast()
                && $appointment->status !== 'cancelled',
        );

        return inertia('public/my-bookings', [
            'signedIn' => $visitor !== null,
            'upcoming' => $upcoming->reverse()->values()->map($this->present(...))->all(),
            'past' => $past->values()->map($this->present(...))->all(),
        ]);
    }

    /**
     * One booking, from the link in an email.
     */
    public function show(Appointment $appointment): InertiaResponse
    {
        $appointment->loadMissing(['profile', 'visitor']);

        // In the language it was booked in, as the emails are.
        if (Locales::supports($appointment->locale)) {
            app()->setLocale($appointment->locale);
        }

        return inertia('public/my-booking', [
            'booking' => $this->present($appointment),
            'cancelled' => session('bookingCancelled', false),
        ]);
    }

    /**
     * Call a booking off, and let the owner know the time is free.
     */
    public function cancel(Appointment $appointment): RedirectResponse
    {
        $appointment->loadMissing(['profile.user', 'visitor']);

        if (! $appointment->cancellableByBooker()) {
            return back()->with('visitorError', __('This booking can no longer be cancelled.'));
        }

        $appointment->forceFill(['status' => 'cancelled'])->save();

        $owner = $appointment->profile->user;

        if ($owner !== null) {
            try {
                $owner->notify(new BookingCancelledByBooker($appointment));
            } catch (\Throwable $e) {
                // The booking is cancelled either way; the owner still sees
                // it in their list.
                report($e);
            }
        }

        return back()->with('bookingCancelled', true);
    }

    /**
     * A booking as the booker sees it.
     *
     * @return array<string, mixed>
     */
    private function present(Appointment $appointment): array
    {
        $profile = $appointment->profile;

        return [
            'id' => $appointment->id,
            'status' => $appointment->status,
            'service' => $appointment->service_name,
            'date' => $appointment->scheduled_at->translatedFormat(__('l, F j, Y')),
            'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
            'with' => [
                'name' => $profile->name,
                'avatarUrl' => $profile->avatarUrl(),
                'url' => $profile->publicUrl(),
            ],
            'canCancel' => $appointment->cancellableByBooker(),
            'googleCalendarUrl' => $appointment->status === 'cancelled' ? null : CalendarLinks::forBooker($appointment),
            'manageUrl' => $appointment->manageUrl(),
            'cancelUrl' => URL::signedRoute('bookings.cancel', $appointment),
        ];
    }
}
