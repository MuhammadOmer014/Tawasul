<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Connector;
use App\Models\Profile;
use App\Models\ProfileHour;
use App\Models\User;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A Wednesday, so "tomorrow" in these tests never lands on a weekend.
     */
    private const TODAY = '2026-08-05 08:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow(self::TODAY);
    }

    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    /**
     * A profile that opens 9am to 5pm on weekdays.
     */
    private function bookableProfile(): Profile
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
            'title' => 'Product Designer',
        ]);

        // 0 = Monday, so 0-4 is the working week.
        foreach (range(0, 6) as $day) {
            ProfileHour::create([
                'profile_id' => $profile->id,
                'day' => $day,
                'opens_at' => '09:00:00',
                'closes_at' => '17:00:00',
                'is_closed' => $day > 4,
            ]);
        }

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $profile;
    }

    private function visitor(): Visitor
    {
        return Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-1',
            'name' => 'Rami Nassar',
        ]);
    }

    public function test_the_calendar_opens_on_the_current_month(): void
    {
        $this->bookableProfile();

        $this->get('/@layla/book')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/booking')
                ->where('calendar.month', '2026-08')
                ->where('calendar.label', 'August 2026')
                // Nothing behind the current month can be booked.
                ->where('calendar.previous', null)
                ->where('calendar.next', '2026-09')
                ->where('date', null)
            );
    }

    public function test_days_the_owner_is_closed_cannot_be_chosen(): void
    {
        $this->bookableProfile();

        $this->get('/@layla/book')
            ->assertInertia(function ($page) {
                $days = collect($page->toArray()['props']['calendar']['days'])
                    ->keyBy('date');

                // Saturday and Sunday are marked closed on the profile.
                $this->assertFalse($days['2026-08-08']['available']);
                $this->assertFalse($days['2026-08-09']['available']);
                $this->assertTrue($days['2026-08-10']['available']);

                // Today is half gone but still has slots; yesterday does not.
                $this->assertTrue($days['2026-08-05']['available']);
                $this->assertFalse($days['2026-08-04']['available']);
            });
    }

    public function test_a_month_in_the_past_falls_back_to_this_one(): void
    {
        $this->bookableProfile();

        $this->get('/@layla/book?month=2020-01')
            ->assertInertia(fn ($page) => $page->where('calendar.month', '2026-08'));
    }

    public function test_slots_run_in_half_hours_up_to_closing(): void
    {
        $this->bookableProfile();

        $this->get('/@layla/book?date=2026-08-06')
            ->assertInertia(function ($page) {
                $slots = collect($page->toArray()['props']['slots']);

                $this->assertSame('9:00 AM', $slots->first()['label']);
                // The last slot has to finish by 5pm.
                $this->assertSame('4:30 PM', $slots->last()['label']);
                $this->assertCount(16, $slots);
            });
    }

    public function test_a_slot_already_taken_is_shown_as_gone(): void
    {
        $profile = $this->bookableProfile();

        Appointment::create([
            'profile_id' => $profile->id,
            'visitor_id' => $this->visitor()->id,
            'scheduled_at' => CarbonImmutable::parse('2026-08-06 11:30'),
        ]);

        $this->get('/@layla/book?date=2026-08-06')
            ->assertInertia(function ($page) {
                $slots = collect($page->toArray()['props']['slots'])
                    ->keyBy('time');

                $this->assertFalse($slots['11:30']['available']);
                $this->assertTrue($slots['11:00']['available']);
            });
    }

    public function test_slots_earlier_today_are_gone(): void
    {
        $this->bookableProfile();

        $this->get('/@layla/book?date=2026-08-05')
            ->assertInertia(function ($page) {
                $slots = collect($page->toArray()['props']['slots'])
                    ->keyBy('time');

                // The clock is at 8am, so the morning is still open.
                $this->assertTrue($slots['09:00']['available']);
            });

        Date::setTestNow('2026-08-05 12:15:00');

        $this->get('/@layla/book?date=2026-08-05')
            ->assertInertia(function ($page) {
                $slots = collect($page->toArray()['props']['slots'])
                    ->keyBy('time');

                $this->assertFalse($slots['09:00']['available']);
                $this->assertFalse($slots['12:00']['available']);
                $this->assertTrue($slots['12:30']['available']);
            });
    }

    /**
     * The details someone books with when they have not signed in.
     *
     * @return array<string, string>
     */
    private function guestDetails(): array
    {
        return [
            'guest_name' => 'Rami Nassar',
            'guest_email' => 'rami@example.com',
            'guest_phone_country' => 'AE',
            'guest_phone' => '50 123 4567',
        ];
    }

    public function test_a_signed_in_visitor_can_take_a_slot(): void
    {
        $profile = $this->bookableProfile();
        $visitor = $this->visitor();

        $this->actingAs($visitor, 'visitor')
            ->post('/@layla/book', ['date' => '2026-08-06', 'time' => '11:30'])
            ->assertRedirect('/@layla/book')
            ->assertSessionHas('booked', [
                'date' => 'Thursday, August 6, 2026',
                'time' => '11:30 AM',
                'email' => $visitor->email,
                'service' => null,
            ]);

        $this->assertDatabaseHas('appointments', [
            'profile_id' => $profile->id,
            'visitor_id' => $visitor->id,
            // Copied off the account so the owner's list reads the same
            // whichever way the slot was taken.
            'guest_name' => 'Rami Nassar',
            // Waits for the owner to confirm it.
            'status' => 'pending',
            'locale' => 'en',
        ]);
    }

    public function test_a_guest_can_book_by_leaving_their_details(): void
    {
        $profile = $this->bookableProfile();

        $this->post('/@layla/book', [
            'date' => '2026-08-06',
            'time' => '11:30',
            ...$this->guestDetails(),
        ])->assertRedirect('/@layla/book');

        $this->assertDatabaseHas('appointments', [
            'profile_id' => $profile->id,
            'visitor_id' => null,
            'guest_name' => 'Rami Nassar',
            'guest_email' => 'rami@example.com',
            'guest_phone_country' => 'AE',
            'guest_phone' => '50 123 4567',
        ]);
    }

    public function test_a_booking_reaches_google_calendar_with_its_local_start(): void
    {
        Http::fake(['script.google.com/*' => Http::response(['ok' => true])]);

        $profile = $this->bookableProfile();

        Connector::create([
            'user_id' => $profile->user_id,
            'provider' => 'google_calendar',
            'settings' => ['url' => 'https://script.google.com/macros/s/abc/exec'],
            'events' => ['appointment.booked'],
            'connected_at' => now(),
        ]);

        $this->post('/@layla/book', [
            'date' => '2026-08-06',
            'time' => '11:30',
            ...$this->guestDetails(),
        ])->assertRedirect('/@layla/book');

        Http::assertSent(fn ($request): bool => $request['event'] === 'appointment.booked'
            && $request['data']['starts_at_local'] === '2026-08-06T11:30:00'
            && $request['data']['duration_minutes'] === 30
            && $request['data']['email'] === 'rami@example.com');
    }

    public function test_a_guest_has_to_leave_contact_details(): void
    {
        $this->bookableProfile();

        $this->post('/@layla/book', ['date' => '2026-08-06', 'time' => '11:30'])
            ->assertSessionHasErrors([
                'guest_name', 'guest_email', 'guest_phone_country', 'guest_phone',
            ]);

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_guest_email_has_to_look_like_one(): void
    {
        $this->bookableProfile();

        $this->post('/@layla/book', [
            'date' => '2026-08-06',
            'time' => '11:30',
            ...$this->guestDetails(),
            'guest_email' => 'not-an-email',
        ])->assertSessionHasErrors('guest_email');

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_signed_in_visitor_is_not_asked_for_details(): void
    {
        $this->bookableProfile();

        $this->actingAs($this->visitor(), 'visitor')
            ->post('/@layla/book', ['date' => '2026-08-06', 'time' => '11:30'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Appointment::count());
    }

    public function test_the_same_slot_cannot_be_taken_twice(): void
    {
        $profile = $this->bookableProfile();

        Appointment::create([
            'profile_id' => $profile->id,
            'visitor_id' => $this->visitor()->id,
            'scheduled_at' => CarbonImmutable::parse('2026-08-06 11:30'),
        ]);

        $other = Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-2',
            'name' => 'Sara Aziz',
        ]);

        $this->actingAs($other, 'visitor')
            ->post('/@layla/book', ['date' => '2026-08-06', 'time' => '11:30'])
            ->assertSessionHasErrors('time');

        $this->assertSame(1, Appointment::count());
    }

    public function test_a_time_the_owner_does_not_open_is_refused(): void
    {
        $this->bookableProfile();

        $this->actingAs($this->visitor(), 'visitor')
            // Eight in the evening, well past closing.
            ->post('/@layla/book', ['date' => '2026-08-06', 'time' => '20:00'])
            ->assertSessionHasErrors('time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_time_in_the_past_is_refused(): void
    {
        $this->bookableProfile();

        $this->actingAs($this->visitor(), 'visitor')
            ->post('/@layla/book', ['date' => '2026-08-04', 'time' => '11:30'])
            ->assertSessionHasErrors('time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_slot_that_is_not_on_the_half_hour_is_refused(): void
    {
        $this->bookableProfile();

        $this->actingAs($this->visitor(), 'visitor')
            ->post('/@layla/book', ['date' => '2026-08-06', 'time' => '11:17'])
            ->assertSessionHasErrors('time');

        $this->assertSame(0, Appointment::count());
    }

    public function test_the_chosen_time_is_carried_in_the_url(): void
    {
        $this->bookableProfile();

        // Keeping it in the URL is what lets a visitor sign in part-way
        // through and land back on the confirm step.
        $this->get('/@layla/book?date=2026-08-06&time=11:30')
            ->assertInertia(fn ($page) => $page
                ->where('time', '11:30')
                ->where('timeLabel', '11:30 AM')
            );
    }

    public function test_a_time_that_is_gone_drops_back_to_the_slot_list(): void
    {
        $profile = $this->bookableProfile();

        Appointment::create([
            'profile_id' => $profile->id,
            'visitor_id' => $this->visitor()->id,
            'scheduled_at' => CarbonImmutable::parse('2026-08-06 11:30'),
        ]);

        $this->get('/@layla/book?date=2026-08-06&time=11:30')
            ->assertInertia(fn ($page) => $page
                ->where('date', '2026-08-06')
                ->where('time', null)
            );
    }

    public function test_an_unknown_handle_has_no_calendar(): void
    {
        $this->get('/@nobody/book')->assertNotFound();
    }
}
