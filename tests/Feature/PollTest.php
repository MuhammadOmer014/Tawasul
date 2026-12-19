<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfilePoll;
use App\Models\ProfilePollOption;
use App\Models\ProfilePollVote;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollTest extends TestCase
{
    use RefreshDatabase;

    private function profile(): Profile
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
            'title' => 'Product Designer',
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $profile;
    }

    /**
     * A poll with the given answers, returned with its options.
     *
     * @param  array<int, string>  $labels
     */
    private function poll(Profile $profile, array $labels = ['Figma', 'Sketch'], mixed $expires = '+2 days'): ProfilePoll
    {
        $poll = ProfilePoll::create([
            'profile_id' => $profile->id,
            'question' => 'Which design tool do you prefer?',
            'expires_at' => $expires === null ? null : now()->parse($expires),
            'is_published' => true,
        ]);

        foreach ($labels as $position => $label) {
            ProfilePollOption::create([
                'profile_poll_id' => $poll->id,
                'label' => $label,
                'position' => $position,
            ]);
        }

        return $poll->load('options');
    }

    private function visitor(string $id = 'g-1', string $name = 'Rami Nassar'): Visitor
    {
        return Visitor::create([
            'provider' => 'google',
            'provider_id' => $id,
            'name' => $name,
        ]);
    }

    public function test_the_polls_page_lists_the_running_polls(): void
    {
        $profile = $this->profile();
        $this->poll($profile);

        $this->get('/@layla/polls')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/polls')
                ->where('polls.0.question', 'Which design tool do you prefer?')
                ->where('polls.0.votes', 0)
                ->where('polls.0.isOpen', true)
            );
    }

    public function test_an_unpublished_poll_is_hidden(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);
        $poll->update(['is_published' => false]);

        $this->get('/@layla/polls')
            ->assertInertia(fn ($page) => $page->where('polls', []));

        $this->get("/@layla/polls/{$poll->id}")->assertNotFound();
    }

    public function test_a_poll_belonging_to_another_profile_is_not_found(): void
    {
        $mine = $this->profile();
        $poll = $this->poll($mine);

        $other = User::factory()->create(['username' => 'omar']);
        $otherProfile = Profile::create([
            'user_id' => $other->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Omar Aziz',
        ]);
        $other->forceFill(['current_profile_id' => $otherProfile->id])->save();

        $this->get("/@omar/polls/{$poll->id}")->assertNotFound();
    }

    public function test_shares_are_worked_out_from_the_votes(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);

        [$figma, $sketch] = $poll->options;

        foreach (['a', 'b', 'c'] as $index => $id) {
            ProfilePollVote::create([
                'profile_poll_id' => $poll->id,
                'profile_poll_option_id' => $index === 2 ? $sketch->id : $figma->id,
                'visitor_id' => $this->visitor($id, "Voter {$id}")->id,
            ]);
        }

        $this->get("/@layla/polls/{$poll->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/poll')
                ->where('poll.votes', 3)
                ->where('poll.options.0.share', 67)
                ->where('poll.options.1.share', 33)
                // Nobody is signed in, so no vote is attributed.
                ->where('poll.votedFor', null)
            );
    }

    public function test_a_poll_with_no_votes_shows_no_share(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);

        $this->get("/@layla/polls/{$poll->id}")
            ->assertInertia(fn ($page) => $page
                ->where('poll.votes', 0)
                ->where('poll.options.0.share', 0)
            );
    }

    public function test_a_signed_in_visitor_can_vote(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);
        $visitor = $this->visitor();

        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/polls/{$poll->id}/vote", [
                'option' => $poll->options->first()->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Thanks for voting!');

        $this->assertDatabaseHas('profile_poll_votes', [
            'profile_poll_id' => $poll->id,
            'profile_poll_option_id' => $poll->options->first()->id,
            'visitor_id' => $visitor->id,
        ]);
    }

    public function test_the_visitors_own_vote_comes_back_with_the_poll(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);
        $visitor = $this->visitor();
        $option = $poll->options->last();

        ProfilePollVote::create([
            'profile_poll_id' => $poll->id,
            'profile_poll_option_id' => $option->id,
            'visitor_id' => $visitor->id,
        ]);

        $this->actingAs($visitor, 'visitor')
            ->get("/@layla/polls/{$poll->id}")
            ->assertInertia(fn ($page) => $page->where('poll.votedFor', $option->id));
    }

    public function test_voting_requires_a_signed_in_visitor(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);

        $this->post("/@layla/polls/{$poll->id}/vote", [
            'option' => $poll->options->first()->id,
        ])->assertRedirect(route('login'));

        $this->assertSame(0, ProfilePollVote::count());
    }

    public function test_a_visitor_only_votes_once(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);
        $visitor = $this->visitor();

        foreach ($poll->options as $option) {
            $this->actingAs($visitor, 'visitor')
                ->post("/@layla/polls/{$poll->id}/vote", ['option' => $option->id]);
        }

        // The second vote is quietly ignored, leaving the first standing.
        $this->assertSame(1, ProfilePollVote::count());
        $this->assertDatabaseHas('profile_poll_votes', [
            'profile_poll_option_id' => $poll->options->first()->id,
        ]);
    }

    public function test_an_option_from_another_poll_is_refused(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile);
        $other = $this->poll($profile, ['Yes', 'No']);

        $this->actingAs($this->visitor(), 'visitor')
            ->post("/@layla/polls/{$poll->id}/vote", [
                'option' => $other->options->first()->id,
            ])
            ->assertSessionHasErrors('option');

        $this->assertSame(0, ProfilePollVote::count());
    }

    public function test_a_closed_poll_cannot_be_voted_on(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile, expires: '-1 day');

        $this->actingAs($this->visitor(), 'visitor')
            ->post("/@layla/polls/{$poll->id}/vote", [
                'option' => $poll->options->first()->id,
            ])
            ->assertSessionHasErrors('option');

        $this->assertSame(0, ProfilePollVote::count());

        $this->get("/@layla/polls/{$poll->id}")
            ->assertInertia(fn ($page) => $page
                ->where('poll.isOpen', false)
                ->where('poll.closing', 'Closed')
            );
    }

    public function test_a_poll_with_no_closing_date_stays_open(): void
    {
        $profile = $this->profile();
        $poll = $this->poll($profile, expires: null);

        $this->get("/@layla/polls/{$poll->id}")
            ->assertInertia(fn ($page) => $page
                ->where('poll.isOpen', true)
                ->where('poll.closing', 'No closing date')
            );
    }

    public function test_an_unknown_handle_has_no_polls(): void
    {
        $this->get('/@nobody/polls')->assertNotFound();
    }
}
