<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicProfile\AppointmentRequest;
use App\Models\Appointment;
use App\Models\Profile;
use App\Models\ProfileOffering;
use App\Support\AppointmentSlots;
use App\Support\ConnectorDelivery;
use App\Support\PhoneCountries;
use App\Support\PublicProfiles;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Response as InertiaResponse;

class AppointmentController extends Controller
{
    /**
     * Show the three-step booking flow.
     */
    public function create(Request $request, string $key): InertiaResponse
    {
        $profile = PublicProfiles::resolve($request, ['hours', 'user']);
        $slots = new AppointmentSlots($profile);

        $month = $this->month($request, $slots);
        $date = $this->date($request, $slots);
        $time = $date === null ? null : $this->time($request, $slots, $date);
        $service = $this->service($profile, $request->integer('service'));

        return inertia('public/booking', [
            'profile' => [
                'name' => $profile->name,
                'username' => $profile->user->username,
                'key' => PublicProfiles::key($request, $profile),
                'title' => $profile->title,
                'avatarUrl' => $profile->avatarUrl(),
                'avatarBackground' => $profile->avatar_background,
            ],
            'calendar' => [
                'month' => $month->format('Y-m'),
                'label' => $month->translatedFormat(__('F Y')),
                // The past cannot be booked, so there is nothing behind the
                // current month worth paging back to.
                'previous' => $month->isSameMonth($slots->today())
                    ? null
                    : $month->subMonth()->format('Y-m'),
                'next' => $month->addMonth()->format('Y-m'),
                'days' => $slots->month($month),
            ],
            'date' => $date?->toDateString(),
            'dateLabel' => $date?->translatedFormat(__('l, F j, Y')),
            'slots' => $date === null ? [] : $slots->on($date),
            // The chosen time lives in the URL rather than in the page, so
            // signing in part-way through comes back to the same step.
            'time' => $time?->format('H:i'),
            'timeLabel' => $time?->translatedFormat(__('g:i A')),
            'countries' => PhoneCountries::options(),
            // A service picked from the shop rides along in the URL, like
            // the date and the time.
            'service' => $service === null ? null : [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $service->price,
                'currency' => $service->currency,
                'durationMinutes' => $service->duration_minutes,
            ],
            'booked' => $request->session()->get('booked'),
        ]);
    }

    /**
     * Take a slot in the owner's calendar.
     */
    public function store(AppointmentRequest $request, string $key): RedirectResponse
    {
        $profile = PublicProfiles::resolve($request, ['hours', 'user']);
        $slots = new AppointmentSlots($profile);

        $service = null;

        if ($request->filled('service_id')) {
            $service = $this->service($profile, (int) $request->validated('service_id'))
                ?? throw ValidationException::withMessages([
                    'service_id' => __('That service is no longer available.'),
                ]);
        }

        $moment = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $request->validated('date').' '.$request->validated('time'),
        )->startOfMinute();

        // Re-checked here because the page was rendered some time ago, and
        // firstOrCreate rather than create because the slot may have gone in
        // the meantime.
        $appointment = $slots->isOpen($moment)
            ? Appointment::firstOrCreate(
                ['profile_id' => $profile->id, 'scheduled_at' => $moment],
                [
                    ...$this->attendee($request),
                    'profile_offering_id' => $service?->id,
                    'service_name' => $service?->name,
                    // Held until the owner confirms it; the booker hears
                    // back by email, in the language they booked in.
                    'status' => 'pending',
                    'locale' => app()->getLocale(),
                ],
            )
            : null;

        if ($appointment === null || ! $appointment->wasRecentlyCreated) {
            throw ValidationException::withMessages([
                'time' => __('That time is no longer available.'),
            ]);
        }

        ConnectorDelivery::notify($profile, 'appointment.booked', [
            'name' => $appointment->guest_name ?? $request->user('visitor')?->name,
            'email' => $appointment->guest_email ?? $request->user('visitor')?->email,
            'phone' => $appointment->guest_phone,
            'service' => $service?->name,
            'date' => $moment->translatedFormat(__('l, F j, Y')),
            'time' => $moment->translatedFormat(__('g:i A')),
            // Wall-clock time with no offset, as the visitor picked it, so a
            // calendar places it in the owner's own time zone.
            'starts_at_local' => $moment->format('Y-m-d\TH:i:00'),
            'duration_minutes' => AppointmentSlots::LENGTH,
        ]);

        return redirect(PublicProfiles::url($request, 'book', $profile))->with('booked', [
            'date' => $moment->translatedFormat(__('l, F j, Y')),
            'time' => $moment->translatedFormat(__('g:i A')),
            'email' => $appointment->guest_email,
            'service' => $service?->name,
        ]);
    }

    /**
     * One of the profile's services that can still be booked.
     */
    private function service(Profile $profile, int $id): ?ProfileOffering
    {
        if ($id <= 0) {
            return null;
        }

        return $profile->offerings()
            ->active()
            ->where('type', ProfileOffering::SERVICE)
            ->find($id);
    }

    /**
     * Who is turning up, from their account or from what they typed.
     *
     * @return array<string, mixed>
     */
    private function attendee(AppointmentRequest $request): array
    {
        $visitor = $request->user('visitor');

        if ($visitor !== null) {
            return [
                'visitor_id' => $visitor->id,
                'guest_name' => $visitor->name,
                'guest_email' => $visitor->email,
            ];
        }

        return [
            'guest_name' => $request->validated('guest_name'),
            'guest_email' => $request->validated('guest_email'),
            'guest_phone_country' => $request->validated('guest_phone_country'),
            'guest_phone' => $request->validated('guest_phone'),
        ];
    }

    /**
     * The slot being confirmed, if it is still one that can be taken.
     */
    private function time(Request $request, AppointmentSlots $slots, CarbonImmutable $date): ?CarbonImmutable
    {
        $asked = $request->string('time')->toString();

        if (preg_match('/^\d{2}:\d{2}$/', $asked) !== 1) {
            return null;
        }

        [$hours, $minutes] = explode(':', $asked);
        $moment = $date->setTime((int) $hours, (int) $minutes);

        return $slots->isOpen($moment) ? $moment : null;
    }

    /**
     * The month being shown, never earlier than the current one.
     */
    private function month(Request $request, AppointmentSlots $slots): CarbonImmutable
    {
        $today = $slots->today()->startOfMonth();
        $asked = $request->string('month')->toString();

        if (preg_match('/^\d{4}-\d{2}$/', $asked) !== 1) {
            return $today;
        }

        $month = CarbonImmutable::createFromFormat('Y-m-d', $asked.'-01')->startOfMonth();

        return $month->lessThan($today) ? $today : $month;
    }

    /**
     * The day whose slots are being shown, if one was chosen.
     */
    private function date(Request $request, AppointmentSlots $slots): ?CarbonImmutable
    {
        $asked = $request->string('date')->toString();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $asked)->startOfDay();

        return $date->lessThan($slots->today()) ? null : $date;
    }
}
