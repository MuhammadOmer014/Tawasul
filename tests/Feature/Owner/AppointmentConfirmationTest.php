<?php

namespace Tests\Feature\Owner;

use App\Models\Appointment;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\AppointmentUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AppointmentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        CarbonImmutable::setTestNow('2026-08-05 09:00:00');

        $this->owner = User::factory()->create(['username' => 'layla']);
        $this->owner->completeOnboarding();

        $profile = $this->owner->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $this->owner->forceFill(['current_profile_id' => $profile->id])->save();

        $this->appointment = Appointment::create([
            'profile_id' => $profile->id,
            'scheduled_at' => CarbonImmutable::parse('2026-08-06 11:30'),
            'guest_name' => 'Rami Nassar',
            'guest_email' => 'rami@example.com',
            'status' => 'pending',
            'locale' => 'de',
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function sentTo(string $email, string $change): void
    {
        Notification::assertSentOnDemand(
            AppointmentUpdated::class,
            function (AppointmentUpdated $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, $change): bool {
                $mail = $notification->toMail($notifiable);

                // A cancelled appointment has nothing to add to a calendar.
                $addsToCalendar = $change !== AppointmentUpdated::CANCELLED;

                return $notifiable->routes['mail'] === $email
                    && $notification->change === $change
                    && $notification->locale === 'de'
                    && str_contains((string) $mail->actionUrl, 'calendar.google.com') === $addsToCalendar
                    && count($mail->rawAttachments) === ($addsToCalendar ? 1 : 0);
            },
        );
    }

    public function test_the_list_offers_a_google_calendar_link_and_the_current_time(): void
    {
        $this->actingAs($this->owner)
            ->get('/my/appointments')
            ->assertInertia(fn ($page) => $page
                ->where('appointments.0.status', 'pending')
                ->where('appointments.0.scheduledDate', '2026-08-06')
                ->where('appointments.0.scheduledTime', '11:30')
                ->where('appointments.0.googleCalendarUrl', fn (string $url) => str_starts_with($url, 'https://calendar.google.com/calendar/render?action=TEMPLATE')
                    && str_contains($url, 'dates=20260806T113000%2F20260806T120000')));
    }

    public function test_confirming_emails_the_booker_in_their_language(): void
    {
        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['status' => 'confirmed'])
            ->assertSessionHas('status', 'Appointment confirmed. An email was sent to rami@example.com.');

        $this->assertSame('confirmed', $this->appointment->refresh()->status);
        $this->sentTo('rami@example.com', AppointmentUpdated::CONFIRMED);
    }

    public function test_moving_an_appointment_confirms_it_and_emails_the_new_time(): void
    {
        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['date' => '2026-08-07', 'time' => '15:00'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $appointment = $this->appointment->refresh();
        $this->assertSame('2026-08-07 15:00', $appointment->scheduled_at->format('Y-m-d H:i'));
        $this->assertSame('confirmed', $appointment->status);
        $this->sentTo('rami@example.com', AppointmentUpdated::RESCHEDULED);
    }

    public function test_an_appointment_cannot_move_into_the_past_or_onto_another(): void
    {
        Appointment::create([
            'profile_id' => $this->appointment->profile_id,
            'scheduled_at' => CarbonImmutable::parse('2026-08-07 15:00'),
            'guest_name' => 'Hana',
        ]);

        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['date' => '2026-08-01', 'time' => '10:00'])
            ->assertSessionHasErrors('date');

        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['date' => '2026-08-07', 'time' => '15:00'])
            ->assertSessionHasErrors('time');

        $this->assertSame('2026-08-06 11:30', $this->appointment->refresh()->scheduled_at->format('Y-m-d H:i'));
        Notification::assertNothingSent();
    }

    public function test_cancelling_emails_the_booker_but_completing_does_not(): void
    {
        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['status' => 'completed']);

        Notification::assertNothingSent();

        $this->actingAs($this->owner)
            ->patch("/my/appointments/{$this->appointment->id}", ['status' => 'cancelled']);

        $this->sentTo('rami@example.com', AppointmentUpdated::CANCELLED);
    }

    public function test_someone_else_cannot_move_the_appointment(): void
    {
        $other = User::factory()->create(['username' => 'omar']);
        $other->completeOnboarding();
        $other->forceFill(['current_profile_id' => $other->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Omar',
        ])->id])->save();

        $this->actingAs($other)
            ->patch("/my/appointments/{$this->appointment->id}", ['date' => '2026-08-07', 'time' => '15:00'])
            ->assertForbidden();

        Notification::assertNothingSent();
    }
}
