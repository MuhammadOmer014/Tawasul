<?php

namespace Tests\Feature\Owner;

use App\Models\Appointment;
use App\Models\Profile;
use App\Models\ProfilePoll;
use App\Models\ProfileReview;
use App\Models\User;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $username = 'layla'): User
    {
        $user = User::factory()->create(['username' => $username]);
        $user->completeOnboarding();

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    public function test_appointments_are_listed_with_the_person_who_booked(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        Appointment::create([
            'profile_id' => $profile->id,
            'scheduled_at' => CarbonImmutable::now()->addDay(),
            'guest_name' => 'Rami Nassar',
            'guest_email' => 'rami@example.com',
            'guest_phone' => '50 123 4567',
        ]);

        $this->actingAs($user)
            ->get('/my/appointments')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('owner/engagement/appointments')
                ->where('appointments.0.name', 'Rami Nassar')
                ->where('appointments.0.bookedWithAccount', false)
            );
    }

    public function test_an_appointment_can_be_cancelled(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $appointment = Appointment::create([
            'profile_id' => $profile->id,
            'scheduled_at' => CarbonImmutable::now()->addDay(),
            'guest_name' => 'Rami',
            'guest_email' => 'rami@example.com',
        ]);

        $this->actingAs($user)
            ->patch("/my/appointments/{$appointment->id}", ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame('cancelled', $appointment->refresh()->status);
    }

    public function test_another_owners_appointment_is_forbidden(): void
    {
        $mine = $this->owner();
        $theirs = $this->owner('omar');

        $appointment = Appointment::create([
            'profile_id' => $theirs->profiles()->firstOrFail()->id,
            'scheduled_at' => CarbonImmutable::now()->addDay(),
            'guest_name' => 'Rami',
            'guest_email' => 'rami@example.com',
        ]);

        $this->actingAs($mine)
            ->patch("/my/appointments/{$appointment->id}", ['status' => 'cancelled'])
            ->assertForbidden();

        $this->assertSame('pending', $appointment->refresh()->status);
    }

    public function test_a_poll_needs_at_least_two_answers(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->post('/my/polls', [
                'question' => 'Only one?',
                'options' => ['Yes'],
            ])
            ->assertSessionHasErrors('options');

        $this->assertSame(0, ProfilePoll::count());
    }

    public function test_a_poll_is_created_with_its_answers(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->post('/my/polls', [
                'question' => 'Which tool?',
                'options' => ['Figma', 'Sketch', 'Other'],
                'closes_in_days' => 7,
            ])
            ->assertRedirect();

        $poll = ProfilePoll::firstOrFail();

        $this->assertSame(3, $poll->options()->count());
        $this->assertTrue($poll->isOpen());
        $this->assertNotNull($poll->expires_at);
    }

    public function test_a_poll_can_be_hidden_and_closed(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $poll = $profile->polls()->create([
            'question' => 'Which tool?',
            'expires_at' => now()->addWeek(),
            'is_published' => true,
        ]);

        $this->actingAs($user)->post("/my/polls/{$poll->id}/toggle");
        $this->assertFalse($poll->refresh()->is_published);

        $this->actingAs($user)->post("/my/polls/{$poll->id}/close");
        $this->assertFalse($poll->refresh()->isOpen());
    }

    public function test_a_review_is_hidden_until_the_owner_approves_it(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $review = ProfileReview::create([
            'profile_id' => $profile->id,
            'author_name' => 'Rami Nassar',
            'rating' => 5,
            'comment' => 'Excellent.',
            'is_published' => false,
        ]);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('reviews.total', 0));

        $this->actingAs($user)
            ->post("/my/reviews/{$review->id}/toggle")
            ->assertRedirect();

        $this->assertTrue($review->refresh()->is_published);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('reviews.total', 1));
    }

    public function test_an_owner_can_reply_to_a_review(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $review = ProfileReview::create([
            'profile_id' => $profile->id,
            'author_name' => 'Rami',
            'rating' => 4,
            'comment' => 'Good work.',
            'is_published' => true,
        ]);

        $this->actingAs($user)
            ->post("/my/reviews/{$review->id}/respond", [
                'response' => 'Thank you, it was a pleasure.',
            ])
            ->assertRedirect();

        $review->refresh();

        $this->assertSame('Thank you, it was a pleasure.', $review->response);
        $this->assertNotNull($review->responded_at);
    }

    public function test_enquiries_are_listed_for_their_owner(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $profile->inquiries()->create([
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'message' => 'Are you free next week?',
        ]);

        $this->actingAs($user)
            ->get('/my/inquiries')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('owner/engagement/inquiries')
                ->where('inquiries.0.name', 'Rami Nassar')
            );
    }

    public function test_a_hidden_poll_leaves_the_public_list(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $poll = $profile->polls()->create([
            'question' => 'Which tool?',
            'is_published' => true,
        ]);

        $this->get('/@layla/polls')
            ->assertInertia(fn ($page) => $page->has('polls', 1));

        $this->actingAs($user)->post("/my/polls/{$poll->id}/toggle");

        $this->get('/@layla/polls')
            ->assertInertia(fn ($page) => $page->has('polls', 0));
    }

    public function test_deleting_a_poll_takes_its_votes_with_it(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $poll = $profile->polls()->create([
            'question' => 'Which tool?',
            'is_published' => true,
        ]);

        $option = $poll->options()->create(['label' => 'Figma', 'position' => 0]);

        $visitor = Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-1',
            'name' => 'Rami',
        ]);

        $poll->votes()->create([
            'profile_poll_option_id' => $option->id,
            'visitor_id' => $visitor->id,
        ]);

        $this->actingAs($user)
            ->delete("/my/polls/{$poll->id}")
            ->assertRedirect();

        $this->assertSame(0, ProfilePoll::count());
        $this->assertDatabaseCount('profile_poll_votes', 0);
    }
}
