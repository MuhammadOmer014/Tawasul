<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Profile;
use App\Models\User;
use App\Models\Visitor;
use App\Notifications\AppointmentReminder;
use App\Notifications\BookingCancelledByBooker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AppointmentReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['app.appointment_timezone' => 'Asia/Dubai']);

        // 09:00 UTC is 13:00 on the owner's wall clock in Dubai.
        $this->travelTo(Carbon::parse('2026-08-05 09:00:00', 'UTC'));

        $this->owner = User::factory()->create(['username' => 'layla']);
        $this->owner->completeOnboarding();

        $this->profile = $this->owner->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $this->owner->forceFill(['current_profile_id' => $this->profile->id])->save();
    }

    private function book(string $at, string $status = 'confirmed', array $extra = []): Appointment
    {
        return Appointment::create([
            'profile_id' => $this->profile->id,
            'scheduled_at' => Carbon::parse($at),
            'guest_name' => 'Rami Nassar',
            'guest_email' => 'rami@example.com',
            'status' => $status,
            'locale' => 'de',
            ...$extra,
        ]);
    }

    private function remindersSent(string $kind): int
    {
        return Notification::sent(new AnonymousNotifiable, AppointmentReminder::class)
            ->filter(fn (AppointmentReminder $n): bool => $n->kind === $kind)
            ->count();
    }

    public function test_the_day_before_reminder_goes_out_once_in_the_bookers_language(): void
    {
        $appointment = $this->book('2026-08-06 11:30');

        $this->artisan('appointments:remind')->assertSuccessful();
        $this->artisan('appointments:remind')->assertSuccessful();

        Notification::assertSentOnDemandTimes(AppointmentReminder::class, 1);
        Notification::assertSentOnDemand(
            AppointmentReminder::class,
            function (AppointmentReminder $notification, array $channels, AnonymousNotifiable $notifiable): bool {
                $mail = $notification->toMail($notifiable);

                return $notifiable->routes['mail'] === 'rami@example.com'
                    && $notification->kind === AppointmentReminder::DAY
                    && $notification->locale === 'de'
                    && str_contains(implode(' ', $mail->outroLines), '/bookings/');
            },
        );
        $this->assertNotNull($appointment->fresh()->reminded_at);
    }

    public function test_reminders_follow_the_owners_wall_clock_not_utc(): void
    {
        // 13:40 in Dubai: 20 minutes away there, though "4 hours" away in UTC.
        $this->book('2026-08-05 13:40');

        $this->artisan('appointments:remind');

        $this->assertSame(1, $this->remindersSent(AppointmentReminder::SOON));
        $this->assertSame(0, $this->remindersSent(AppointmentReminder::DAY));
    }

    public function test_each_owner_is_reminded_on_their_own_countrys_clock(): void
    {
        // 09:00 UTC is 11:00 in Berlin (summer time) and 13:00 in Dubai.
        $this->profile->forceFill(['phone_country' => 'DE'])->save();
        $this->assertSame('Europe/Berlin', $this->profile->timezone());

        // 11:40 in Berlin is 40 minutes away there.
        $this->book('2026-08-05 11:40');

        $this->artisan('appointments:remind');

        $this->assertSame(1, $this->remindersSent(AppointmentReminder::SOON));
    }

    public function test_a_chosen_time_zone_wins_over_the_country(): void
    {
        // New York is 05:00 when it is 09:00 UTC.
        $this->profile->forceFill(['phone_country' => 'DE', 'timezone' => 'America/New_York'])->save();

        // 05:30 is half an hour away in New York, long gone in Berlin.
        $this->book('2026-08-05 05:30');

        $this->artisan('appointments:remind');

        $this->assertSame(1, $this->remindersSent(AppointmentReminder::SOON));
    }

    public function test_countries_spanning_several_zones_use_their_main_one(): void
    {
        $this->assertSame('America/New_York', Profile::zoneForCountry('US'));
        $this->assertSame('Europe/Madrid', Profile::zoneForCountry('es'));
        $this->assertSame('Asia/Dubai', Profile::zoneForCountry('AE'));
        $this->assertNull(Profile::zoneForCountry(null));
    }

    public function test_the_owner_can_choose_a_time_zone_with_their_hours(): void
    {
        $days = collect(range(0, 6))->map(fn (int $day): array => [
            'day' => $day, 'is_closed' => false, 'opens_at' => '09:00', 'closes_at' => '17:00',
        ])->all();

        $this->actingAs($this->owner)
            ->put("/my/profiles/{$this->profile->id}/hours", ['days' => $days, 'timezone' => 'Europe/London'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Europe/London', $this->profile->fresh()->timezone());

        $this->actingAs($this->owner)
            ->put("/my/profiles/{$this->profile->id}/hours", ['days' => $days, 'timezone' => 'Mars/Olympus'])
            ->assertSessionHasErrors('timezone');
    }

    public function test_the_soon_reminder_follows_the_day_before_one(): void
    {
        $appointment = $this->book('2026-08-06 11:30');

        $this->artisan('appointments:remind');

        // Next morning, 10:45 in Dubai.
        $this->travelTo(Carbon::parse('2026-08-06 06:45:00', 'UTC'));
        $this->artisan('appointments:remind');
        $this->artisan('appointments:remind');

        $this->assertSame(1, $this->remindersSent(AppointmentReminder::DAY));
        $this->assertSame(1, $this->remindersSent(AppointmentReminder::SOON));
        $this->assertNotNull($appointment->fresh()->reminded_soon_at);
    }

    public function test_pending_cancelled_far_off_and_past_bookings_get_no_reminder(): void
    {
        $this->book('2026-08-05 15:00', 'pending');
        $this->book('2026-08-05 16:00', 'cancelled');
        $this->book('2026-08-09 10:00');
        $this->book('2026-08-05 12:00');

        $this->artisan('appointments:remind');

        Notification::assertNothingSent();
    }

    public function test_moving_an_appointment_clears_its_reminders(): void
    {
        $appointment = $this->book('2026-08-06 11:30', 'confirmed', ['reminded_at' => now()]);

        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$appointment->id}", ['date' => '2026-08-07', 'time' => '10:00'])
            ->assertSessionHasNoErrors();

        $this->assertNull($appointment->fresh()->reminded_at);
    }

    public function test_the_owner_can_send_a_reminder_by_hand(): void
    {
        $appointment = $this->book('2026-08-10 11:30');

        $this->actingAs($this->owner)
            ->post("/my/appointments/{$appointment->id}/remind")
            ->assertSessionHas('status');

        $this->assertSame(1, $this->remindersSent(AppointmentReminder::MANUAL));
    }

    public function test_a_pending_or_someone_elses_booking_cannot_be_reminded_by_hand(): void
    {
        $pending = $this->book('2026-08-10 11:30', 'pending');

        $this->actingAs($this->owner)
            ->post("/my/appointments/{$pending->id}/remind")
            ->assertSessionHas('error');

        $stranger = User::factory()->create();
        $stranger->completeOnboarding();
        $confirmed = $this->book('2026-08-10 12:00');

        $this->actingAs($stranger)
            ->post("/my/appointments/{$confirmed->id}/remind")
            ->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_a_signed_in_visitor_sees_what_they_booked(): void
    {
        $visitor = Visitor::create([
            'provider' => 'google', 'provider_id' => 'g-1', 'name' => 'Rami', 'email' => 'rami@example.com',
        ]);
        $this->book('2026-08-10 11:30', 'confirmed', ['visitor_id' => $visitor->id]);
        $this->book('2026-08-01 11:30', 'completed', ['visitor_id' => $visitor->id]);
        $this->book('2026-08-11 11:30');

        $this->actingAs($visitor, 'visitor')
            ->get('/visitor/bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/my-bookings')
                ->where('signedIn', true)
                ->has('upcoming', 1)
                ->has('past', 1)
                ->where('upcoming.0.with.name', 'Layla Haddad')
                ->where('upcoming.0.canCancel', true)
                ->where('past.0.canCancel', false));
    }

    public function test_signed_out_the_bookings_page_asks_to_sign_in(): void
    {
        $this->get('/visitor/bookings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('signedIn', false)->has('upcoming', 0));
    }

    public function test_the_email_link_opens_the_booking_and_a_bare_link_does_not(): void
    {
        $appointment = $this->book('2026-08-10 11:30');

        $this->get($appointment->manageUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/my-booking')
                ->where('booking.id', $appointment->id));

        $this->get("/bookings/{$appointment->id}")->assertForbidden();
    }

    public function test_the_booker_can_cancel_and_the_owner_is_told(): void
    {
        $appointment = $this->book('2026-08-10 11:30');

        $this->post(URL::signedRoute('bookings.cancel', $appointment))
            ->assertRedirect()
            ->assertSessionHas('bookingCancelled', true);

        $this->assertSame('cancelled', $appointment->fresh()->status);
        Notification::assertSentTo($this->owner, BookingCancelledByBooker::class);
    }

    public function test_a_past_booking_cannot_be_cancelled(): void
    {
        $appointment = $this->book('2026-08-05 10:00');

        $this->post(URL::signedRoute('bookings.cancel', $appointment))
            ->assertSessionHas('visitorError');

        $this->assertSame('confirmed', $appointment->fresh()->status);
    }
}
