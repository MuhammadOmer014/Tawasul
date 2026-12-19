<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfilePostLike;
use App\Models\ProfilePostSave;
use App\Models\ProfileStory;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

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

    private function visitor(string $id = 'g-1'): Visitor
    {
        return Visitor::create([
            'provider' => 'google',
            'provider_id' => $id,
            'name' => 'Rami Nassar',
        ]);
    }

    public function test_a_post_can_be_published_and_deleted(): void
    {
        Storage::fake('public');

        $user = $this->owner();

        $this->actingAs($user)->post('/my/posts', [
            'caption' => 'A new case study.',
            'image' => UploadedFile::fake()->image('post.jpg'),
        ])->assertRedirect();

        $post = ProfilePost::firstOrFail();
        Storage::disk('public')->assertExists($post->path);

        $this->actingAs($user)
            ->delete("/my/posts/{$post->id}")
            ->assertRedirect();

        Storage::disk('public')->assertMissing($post->path);
        $this->assertSame(0, ProfilePost::count());
    }

    public function test_a_post_on_another_profile_cannot_be_deleted(): void
    {
        $mine = $this->owner();
        $theirs = User::factory()->create(['username' => 'omar']);
        $theirs->completeOnboarding();
        $theirProfile = $theirs->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Omar Aziz',
        ]);
        $theirs->forceFill(['current_profile_id' => $theirProfile->id])->save();

        $post = ProfilePost::create([
            'profile_id' => $theirProfile->id,
            'caption' => 'Theirs.',
        ]);

        $this->actingAs($mine)
            ->delete("/my/posts/{$post->id}")
            ->assertForbidden();

        $this->assertSame(1, ProfilePost::count());
    }

    public function test_a_story_is_given_a_days_life(): void
    {
        Storage::fake('public');

        $user = $this->owner();

        $this->actingAs($user)->post('/my/stories', [
            'caption' => 'Behind the scenes',
            'image' => UploadedFile::fake()->image('story.jpg'),
        ])->assertRedirect();

        $story = ProfileStory::firstOrFail();

        $this->assertNotNull($story->expires_at);
        $this->assertTrue($story->expires_at->between(now()->addHours(23), now()->addHours(25)));
        $this->assertFalse($story->hasExpired());
    }

    public function test_an_expired_story_leaves_the_public_strip(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        ProfileStory::create([
            'profile_id' => $profile->id,
            'author_name' => 'Layla',
            'position' => 0,
            'expires_at' => now()->subHour(),
        ]);

        ProfileStory::create([
            'profile_id' => $profile->id,
            'author_name' => 'Layla',
            'position' => 1,
            'expires_at' => now()->addHour(),
        ]);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->has('stories', 1));

        // Still in the table, so the owner can see what they posted.
        $this->assertSame(2, ProfileStory::count());
    }

    public function test_pruning_clears_stories_that_expired_a_day_ago(): void
    {
        Storage::fake('public');

        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        ProfileStory::create([
            'profile_id' => $profile->id,
            'author_name' => 'Layla',
            'position' => 0,
            'expires_at' => now()->subDays(2),
        ]);

        ProfileStory::create([
            'profile_id' => $profile->id,
            'author_name' => 'Layla',
            'position' => 1,
            'expires_at' => now()->subHours(2),
        ]);

        $this->artisan('stories:prune')->assertSuccessful();

        // A day of grace, so yesterday's story is still listed for its owner.
        $this->assertSame(1, ProfileStory::count());
    }

    public function test_a_like_is_recorded_against_the_visitor(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $post = ProfilePost::create(['profile_id' => $profile->id, 'caption' => 'Hi']);

        $visitor = $this->visitor();

        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/posts/{$post->id}/like")
            ->assertRedirect();

        $this->assertSame(1, ProfilePostLike::count());
        $this->assertSame(1, $post->refresh()->likes_count);

        // The same button unlikes.
        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/posts/{$post->id}/like");

        $this->assertSame(0, ProfilePostLike::count());
        $this->assertSame(0, $post->refresh()->likes_count);
    }

    public function test_a_visitor_can_only_like_once(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $post = ProfilePost::create(['profile_id' => $profile->id, 'caption' => 'Hi']);

        foreach (['a', 'b'] as $id) {
            $this->actingAs($this->visitor($id), 'visitor')
                ->post("/@layla/posts/{$post->id}/like");
        }

        $this->assertSame(2, ProfilePostLike::count());
        $this->assertSame(2, $post->refresh()->likes_count);
    }

    public function test_liking_needs_an_account(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $post = ProfilePost::create(['profile_id' => $profile->id, 'caption' => 'Hi']);

        $this->post("/@layla/posts/{$post->id}/like")
            ->assertRedirect(route('login'));

        $this->assertSame(0, ProfilePostLike::count());
    }

    public function test_a_save_is_recorded_and_shown_back(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $post = ProfilePost::create(['profile_id' => $profile->id, 'caption' => 'Hi']);

        $visitor = $this->visitor();

        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/posts/{$post->id}/save");

        $this->assertSame(1, ProfilePostSave::count());

        $this->actingAs($visitor, 'visitor')
            ->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('posts.0.isSaved', true));
    }

    public function test_the_owner_can_hide_and_show_a_comment(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $post = ProfilePost::create(['profile_id' => $profile->id, 'caption' => 'Hi']);

        $comment = ProfilePostComment::create([
            'profile_post_id' => $post->id,
            'visitor_id' => $this->visitor()->id,
            'author_name' => 'Rami Nassar',
            'body' => 'Nice work.',
            'is_published' => true,
        ]);

        $this->actingAs($user)
            ->post("/my/comments/{$comment->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($comment->refresh()->is_published);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->has('posts.0.comments', 0));

        // The owner still sees it, marked hidden.
        $this->actingAs($user)
            ->get('/my/posts')
            ->assertInertia(fn ($page) => $page
                ->has('posts.0.comments', 1)
                ->where('posts.0.comments.0.isPublished', false)
            );
    }

    public function test_a_comment_on_someone_elses_post_cannot_be_moderated(): void
    {
        $mine = $this->owner();

        $theirs = User::factory()->create(['username' => 'omar']);
        $theirs->completeOnboarding();
        $theirProfile = $theirs->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Omar Aziz',
        ]);
        $theirs->forceFill(['current_profile_id' => $theirProfile->id])->save();

        $post = ProfilePost::create(['profile_id' => $theirProfile->id, 'caption' => 'Hi']);
        $comment = ProfilePostComment::create([
            'profile_post_id' => $post->id,
            'visitor_id' => $this->visitor()->id,
            'author_name' => 'Rami',
            'body' => 'Hello',
            'is_published' => true,
        ]);

        $this->actingAs($mine)
            ->post("/my/comments/{$comment->id}/toggle")
            ->assertForbidden();

        $this->assertTrue($comment->refresh()->is_published);
    }
}
