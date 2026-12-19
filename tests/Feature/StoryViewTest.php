<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfileStory;
use App\Models\ProfileStoryView;
use App\Models\User;
use App\Models\Visitor;
use App\Support\StoryViewers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Who watched a story and how often, and the ring a watched story loses.
 */
class StoryViewTest extends TestCase
{
    use RefreshDatabase;

    private const GUEST = '0b5e3b0e-4f5c-4c55-9a43-2f7f3c8a1d10';

    private function owner(): User
    {
        $user = User::factory()->create(['username' => 'layla']);
        $user->completeOnboarding();

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    private function story(User $owner, array $attributes = []): ProfileStory
    {
        return ProfileStory::create([
            'profile_id' => $owner->current_profile_id,
            'author_name' => 'Layla Haddad',
            'position' => 0,
            'expires_at' => now()->addDay(),
            ...$attributes,
        ]);
    }

    private function visitor(): Visitor
    {
        return Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-1',
            'name' => 'Rami Nassar',
        ]);
    }

    public function test_a_guest_is_counted_once_per_person_and_once_per_view(): void
    {
        $story = $this->story($this->owner());

        // A first-time guest is given an id in a cookie the browser will keep:
        // site-wide, with no stray domain.
        $cookie = collect(
            $this->post("/@layla/stories/{$story->id}/view")
                ->assertOk()
                ->assertExactJson(['views' => 1])
                ->assertCookie(StoryViewers::COOKIE)
                ->headers->getCookies()
        )->first(fn ($cookie) => $cookie->getName() === StoryViewers::COOKIE);

        $this->assertSame('/', $cookie->getPath());
        $this->assertNull($cookie->getDomain());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());

        // The same guest coming back is the same viewer, seen twice more.
        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");
        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view")
            ->assertExactJson(['views' => 3]);

        $this->assertSame(2, ProfileStoryView::count());

        $guest = ProfileStoryView::where('viewer_key', 'guest:'.self::GUEST)->sole();
        $this->assertSame(2, $guest->views);
        $this->assertNull($guest->visitor_id);
    }

    public function test_a_signed_in_visitor_is_known_by_name_to_the_owner(): void
    {
        $owner = $this->owner();
        $story = $this->story($owner);
        $visitor = $this->visitor();

        // A guest first: once signed in, a test stays signed in.
        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");
        $this->actingAs($visitor, 'visitor')->post("/@layla/stories/{$story->id}/view");
        $this->actingAs($visitor, 'visitor')->post("/@layla/stories/{$story->id}/view");

        $this->actingAs($owner, 'web')->get('/my/posts')
            ->assertOk()->assertInertia(fn ($page) => $page
            ->where('stories.0.viewers', 2)
            ->where('stories.0.views', 3)
            ->where('stories.0.viewerList', fn ($list) => collect($list)->contains(fn ($viewer) => $viewer['name'] === 'Rami Nassar' && $viewer['views'] === 2)
                && collect($list)->contains(fn ($viewer) => $viewer['name'] === null && $viewer['views'] === 1)));
    }

    public function test_the_owner_watching_their_own_story_is_not_a_view(): void
    {
        $owner = $this->owner();
        $story = $this->story($owner);

        $this->actingAs($owner)->post("/@layla/stories/{$story->id}/view")
            ->assertExactJson(['views' => 0]);

        $this->assertSame(0, ProfileStoryView::count());
    }

    public function test_the_owner_signed_in_through_the_login_form_is_not_a_view(): void
    {
        $owner = $this->owner();
        $story = $this->story($owner);

        $this->post('/login', ['email' => $owner->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($owner);

        $this->post("/@layla/stories/{$story->id}/view")->assertOk();

        $this->assertSame(0, ProfileStoryView::count());
    }

    public function test_only_a_live_story_on_this_profile_can_be_counted(): void
    {
        $story = $this->story($this->owner(), ['expires_at' => now()->subMinute()]);

        $this->post("/@layla/stories/{$story->id}/view")->assertNotFound();

        $other = User::factory()->create(['username' => 'omar']);
        $otherProfile = $other->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Omar Khalil',
        ]);
        $other->forceFill(['current_profile_id' => $otherProfile->id])->save();
        $elsewhere = $this->story($other);

        $this->post("/@layla/stories/{$elsewhere->id}/view")->assertNotFound();

        $this->assertSame(0, ProfileStoryView::count());
    }

    public function test_a_watched_story_is_marked_seen_for_that_viewer_only(): void
    {
        $story = $this->story($this->owner());

        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");

        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('stories.0.seen', true));

        // Someone else has not seen it.
        $this->withCookie(StoryViewers::COOKIE, '7d1c2a4e-9b3f-4e8a-8c61-5a0f2b9d3e47')->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('stories.0.seen', false));
    }

    public function test_everyone_sees_how_many_times_a_story_was_viewed(): void
    {
        $story = $this->story($this->owner());

        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");
        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");

        $this->withCookie(StoryViewers::COOKIE, '7d1c2a4e-9b3f-4e8a-8c61-5a0f2b9d3e47')->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('stories.0.views', 2));
    }

    public function test_only_the_owner_sees_who_watched_from_their_public_page(): void
    {
        $owner = $this->owner();
        $story = $this->story($owner);
        $visitor = $this->visitor();

        $this->withCookie(StoryViewers::COOKIE, self::GUEST)->post("/@layla/stories/{$story->id}/view");
        $this->actingAs($visitor, 'visitor')->post("/@layla/stories/{$story->id}/view");

        // A visitor gets the count and nothing about who.
        $this->get('/@layla')->assertInertia(fn ($page) => $page
            ->where('stories.0.views', 2)
            ->where('stories.0.audience', null));

        $this->actingAs($owner, 'web')->get('/@layla')->assertInertia(fn ($page) => $page
            ->where('stories.0.views', 2)
            ->where('stories.0.audience.viewers', 2)
            ->where('stories.0.audience.viewerList', fn ($list) => collect($list)->pluck('name')->contains('Rami Nassar')));
    }

    public function test_views_go_with_the_story(): void
    {
        $owner = $this->owner();
        $story = $this->story($owner);

        $this->post("/@layla/stories/{$story->id}/view");
        $this->actingAs($owner)->delete("/my/stories/{$story->id}");

        $this->assertSame(0, ProfileStoryView::count());
    }
}
