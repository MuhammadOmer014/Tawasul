<?php

namespace Tests\Feature\Owner;

use App\Models\Connector;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Page;
use App\Models\PageMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $user = User::factory()->create();
        $user->completeOnboarding();

        return $user;
    }

    public function test_a_page_is_created_with_a_unique_slug(): void
    {
        $user = $this->owner();

        foreach (['Design Notes', 'Design Notes'] as $name) {
            $this->actingAs($user)->post('/my/pages', ['name' => $name]);
        }

        $slugs = Page::pluck('slug')->all();

        $this->assertSame(['design-notes', 'design-notes-2'], $slugs);
    }

    public function test_a_draft_page_is_not_public(): void
    {
        $user = $this->owner();
        $page = $user->pages()->create([
            'name' => 'Design Notes',
            'slug' => 'design-notes',
        ]);

        $this->get('/p/design-notes')->assertNotFound();

        $this->actingAs($user)->patch("/my/pages/{$page->id}", [
            'name' => 'Design Notes',
            'is_published' => '1',
        ]);

        $this->get('/p/design-notes')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('public/page'));
    }

    public function test_another_owners_page_cannot_be_edited(): void
    {
        $mine = $this->owner();
        $theirs = $this->owner();

        $page = $theirs->pages()->create(['name' => 'Theirs', 'slug' => 'theirs']);

        $this->actingAs($mine)
            ->patch("/my/pages/{$page->id}", ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->assertSame('Theirs', $page->refresh()->name);
    }

    public function test_following_a_page_toggles(): void
    {
        $owner = $this->owner();
        $page = $owner->pages()->create([
            'name' => 'Design Notes',
            'slug' => 'design-notes',
            'is_published' => true,
        ]);

        $follower = $this->owner();

        $this->actingAs($follower)->post('/p/design-notes/follow');
        $this->assertSame(1, PageMember::count());

        $this->actingAs($follower)->post('/p/design-notes/follow');
        $this->assertSame(0, PageMember::count());

        $this->assertSame($page->id, $page->refresh()->id);
    }

    public function test_following_needs_an_account(): void
    {
        $owner = $this->owner();
        $owner->pages()->create([
            'name' => 'Design Notes',
            'slug' => 'design-notes',
            'is_published' => true,
        ]);

        $this->post('/p/design-notes/follow')->assertRedirect(route('login'));

        $this->assertSame(0, PageMember::count());
    }

    public function test_a_group_owner_is_a_member_of_their_own_group(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->post('/my/groups', [
            'name' => 'Dubai Designers',
            'privacy' => 'private',
        ])->assertRedirect();

        $group = Group::firstOrFail();

        $this->assertSame(1, $group->members()->count());
        $this->assertSame('owner', $group->members()->first()->role);
    }

    public function test_someone_is_added_to_a_group_by_email(): void
    {
        $user = $this->owner();
        $group = $user->groups()->create(['name' => 'Crew', 'slug' => 'crew']);

        $friend = User::factory()->create(['email' => 'friend@example.com']);

        $this->actingAs($user)->post("/my/groups/{$group->id}/members", [
            'email' => 'friend@example.com',
            'role' => 'member',
        ])->assertRedirect();

        $this->assertSame(1, GroupMember::where('user_id', $friend->id)->count());
    }

    public function test_an_unknown_address_is_reported_rather_than_ignored(): void
    {
        $user = $this->owner();
        $group = $user->groups()->create(['name' => 'Crew', 'slug' => 'crew']);

        $this->actingAs($user)
            ->post("/my/groups/{$group->id}/members", [
                'email' => 'nobody@example.com',
                'role' => 'member',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, GroupMember::count());
    }

    public function test_the_owner_cannot_be_removed_from_their_own_group(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->post('/my/groups', [
            'name' => 'Crew',
            'privacy' => 'private',
        ]);

        $group = Group::firstOrFail();
        $membership = $group->members()->firstOrFail();

        $this->actingAs($user)
            ->delete("/my/groups/{$group->id}/members/{$membership->id}")
            ->assertSessionHas('error');

        $this->assertSame(1, GroupMember::count());
    }

    public function test_a_connector_that_is_not_set_up_says_so(): void
    {
        config()->set('services.google', ['client_id' => null, 'client_secret' => null]);

        $user = $this->owner();

        $this->actingAs($user)
            ->post('/my/connectors/microsoft_outlook')
            ->assertSessionHas('error');

        $this->assertSame(0, Connector::count());
    }

    public function test_an_oauth_connector_is_coming_soon_even_when_configured(): void
    {
        // The OAuth handshake is not built, so credentials alone change
        // nothing: no row is written and nothing claims to be linked.
        config()->set('services.google', ['client_id' => 'id', 'client_secret' => 'secret']);

        $this->actingAs($this->owner())
            ->post('/my/connectors/microsoft_outlook')
            ->assertSessionHas('error');

        $this->assertSame(0, Connector::count());
    }

    public function test_an_unknown_connector_is_not_found(): void
    {
        $this->actingAs($this->owner())
            ->post('/my/connectors/myspace')
            ->assertNotFound();
    }

    public function test_a_token_is_encrypted_at_rest(): void
    {
        $user = $this->owner();

        Connector::create([
            'user_id' => $user->id,
            'provider' => 'microsoft_outlook',
            'access_token' => 'secret-token',
        ]);

        $raw = DB::table('connectors')->value('access_token');

        $this->assertNotSame('secret-token', $raw);
        $this->assertSame('secret-token', Connector::firstOrFail()->access_token);
    }
}
