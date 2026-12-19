<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfileHour;
use App\Models\ProfileLink;
use App\Models\ProfileMedium;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfileProject;
use App\Models\ProfileReview;
use App\Models\ProfileStory;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A finished account whose handle resolves to a live profile.
     */
    private function publishedUser(array $profileAttributes = []): User
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = Profile::create([
            'user_id' => $user->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
            'title' => 'Product Designer',
            'company_name' => 'Cedar Hotel',
            'email' => 'layla@cedarhotel.com',
            'phone_country' => 'AE',
            'phone_number' => '50 123 4567',
            ...$profileAttributes,
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    public function test_a_handle_opens_the_public_profile(): void
    {
        $this->publishedUser();

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/profile')
                ->where('profile.name', 'Layla Haddad')
                ->where('profile.email', 'layla@cedarhotel.com')
                ->where('profile.phone', '+971 50 123 4567')
            );
    }

    public function test_an_unknown_handle_is_not_found(): void
    {
        $this->get('/@nobody')->assertNotFound();
    }

    public function test_a_profile_is_live_before_onboarding_is_finished(): void
    {
        // The profile exists from the account step onwards; the steps after it
        // change nothing a visitor sees.
        $user = $this->publishedUser();
        $user->forceFill(['onboarding_completed_at' => null])->save();

        $this->get('/@layla')->assertOk();
    }

    public function test_a_handle_without_a_profile_is_not_found(): void
    {
        User::factory()->create([
            'username' => 'layla',
            'current_profile_id' => null,
        ]);

        $this->get('/@layla')->assertNotFound();
    }

    public function test_a_deactivated_profile_has_no_public_page(): void
    {
        $this->publishedUser(['is_active' => false]);

        $this->get('/@layla')->assertNotFound();
    }

    public function test_links_and_hours_are_shown(): void
    {
        $user = $this->publishedUser();

        ProfileLink::create([
            'profile_id' => $user->current_profile_id,
            'platform' => 'linkedin',
            'url' => 'https://linkedin.com/in/layla',
            'position' => 0,
        ]);

        ProfileHour::create([
            'profile_id' => $user->current_profile_id,
            'day' => 0,
            'opens_at' => '09:00:00',
            'closes_at' => '17:00:00',
        ]);

        ProfileHour::create([
            'profile_id' => $user->current_profile_id,
            'day' => 6,
            'is_closed' => true,
        ]);

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('links.0.platform', 'linkedin')
                ->where('links.0.label', 'LinkedIn')
                ->where('hours.0.day', 'Monday')
                ->where('hours.0.summary', '9:00 AM – 5:00 PM')
                ->where('hours.1.day', 'Sunday')
                ->where('hours.1.summary', 'Closed')
            );
    }

    public function test_the_contact_card_downloads(): void
    {
        $this->publishedUser();

        $response = $this->get('/@layla/vcard');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/vcard; charset=utf-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="layla.vcf"');

        $body = $response->getContent();

        $this->assertStringContainsString('FN:Layla Haddad', $body);
        $this->assertStringContainsString('EMAIL;TYPE=INTERNET:layla@cedarhotel.com', $body);
        $this->assertStringContainsString('TEL;TYPE=CELL:+971 50 123 4567', $body);
    }

    public function test_commas_in_contact_details_are_escaped(): void
    {
        $this->publishedUser([
            'name' => 'Haddad, Layla',
            'location' => 'Business Bay, Dubai',
        ]);

        $body = $this->get('/@layla/vcard')->getContent();

        // Unescaped commas would split the field into extra vCard values.
        $this->assertStringContainsString('FN:Haddad\\, Layla', $body);
        $this->assertStringContainsString('ADR;TYPE=WORK:;;Business Bay\\, Dubai', $body);
    }

    public function test_a_handle_with_illegal_characters_does_not_match(): void
    {
        $this->get('/@not-a-handle')->assertNotFound();
    }

    // Projects

    public function test_projects_are_listed_in_order_with_a_badge_fallback(): void
    {
        $user = $this->publishedUser();

        ProfileProject::create([
            'profile_id' => $user->current_profile_id,
            'name' => 'Morva labs',
            'description' => 'Visual design, Branding',
            'position' => 1,
        ]);

        ProfileProject::create([
            'profile_id' => $user->current_profile_id,
            'name' => 'Rectangle',
            'description' => 'Product design, Icon design',
            'url' => 'https://example.com/rectangle',
            'icon' => 'square',
            'colour' => '#4f46e5',
            'position' => 0,
        ]);

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('projects.0.name', 'Rectangle')
                ->where('projects.0.icon', 'square')
                ->where('projects.1.name', 'Morva labs')
                // No icon, so the row falls back to the name's initial.
                ->where('projects.1.icon', null)
                ->where('projects.1.initial', 'M')
                ->where('projects.1.url', null)
            );
    }

    // Media and posts

    public function test_media_is_grouped_by_type_with_its_own_details(): void
    {
        $user = $this->publishedUser();

        ProfileMedium::create([
            'profile_id' => $user->current_profile_id,
            'type' => 'video',
            'title' => 'Product demo',
            'duration' => '4:12',
            'position' => 1,
        ]);

        ProfileMedium::create([
            'profile_id' => $user->current_profile_id,
            'type' => 'file',
            'title' => 'Design system',
            'file_size' => '4.2 MB',
            'extension' => 'PDF',
            'position' => 0,
        ]);

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('media.0.type', 'file')
                ->where('media.0.extension', 'PDF')
                ->where('media.1.type', 'video')
                ->where('media.1.duration', '4:12')
                // Nothing uploaded, so the page falls back to a placeholder.
                ->where('media.1.source', null)
            );
    }

    public function test_posts_carry_their_comments_newest_first(): void
    {
        $user = $this->publishedUser();

        $older = ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'An older post.',
            'likes_count' => 12,
        ]);

        // Timestamps are not mass-assignable, so it is backdated afterwards.
        $older->forceFill(['created_at' => now()->subDay()])->save();

        ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'The newest post.',
            'likes_count' => 30,
        ]);

        ProfilePostComment::create([
            'profile_post_id' => $older->id,
            'author_name' => 'Sarah Chen',
            'body' => 'Looks great.',
            'is_published' => true,
        ]);

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('posts.0.caption', 'The newest post.')
                ->where('posts.0.likes', 30)
                ->where('posts.1.caption', 'An older post.')
                ->where('posts.1.comments.0.author', 'Sarah Chen')
            );
    }

    public function test_stories_are_listed_with_a_short_name(): void
    {
        $user = $this->publishedUser();

        ProfileStory::create([
            'profile_id' => $user->current_profile_id,
            'author_name' => 'Sarah Chen',
            'caption' => 'Latest exploration',
            'position' => 0,
        ]);

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stories.0.author', 'Sarah Chen')
                ->where('stories.0.shortName', 'Sarah')
            );
    }

    public function test_a_signed_in_visitor_can_comment(): void
    {
        $user = $this->publishedUser();

        $post = ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'A post.',
        ]);

        $visitor = Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-1',
            'name' => 'Rami Nassar',
        ]);

        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/posts/{$post->id}/comment", [
                'body' => 'Looks great.',
            ])
            ->assertRedirect();

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page
                // The name comes from the account, not the payload.
                ->where('posts.0.comments.0.author', 'Rami Nassar')
                ->where('posts.0.comments.0.body', 'Looks great.')
            );
    }

    public function test_commenting_requires_a_signed_in_visitor(): void
    {
        $user = $this->publishedUser();

        $post = ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'A post.',
        ]);

        $this->post("/@layla/posts/{$post->id}/comment", [
            'body' => 'Looks great.',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, ProfilePostComment::count());
    }

    public function test_a_card_owner_is_not_a_visitor(): void
    {
        $user = $this->publishedUser();

        $post = ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'A post.',
        ]);

        // Signing in as a card owner grants nothing on the visitor guard.
        $this->actingAs($user)
            ->post("/@layla/posts/{$post->id}/comment", ['body' => 'Hello.'])
            ->assertRedirect(route('login'));
    }

    public function test_a_comment_the_owner_has_hidden_is_left_off_the_feed(): void
    {
        $user = $this->publishedUser();

        $post = ProfilePost::create([
            'profile_id' => $user->current_profile_id,
            'caption' => 'A post.',
        ]);

        ProfilePostComment::create([
            'profile_post_id' => $post->id,
            'author_name' => 'Spammer',
            'body' => 'Hidden by the owner.',
            'is_published' => false,
        ]);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('posts.0.comments', []));
    }

    public function test_a_comment_cannot_be_left_on_another_profiles_post(): void
    {
        $this->publishedUser();

        $other = User::factory()->create(['username' => 'rami']);
        $otherProfile = Profile::create([
            'user_id' => $other->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Rami Nassar',
        ]);

        $post = ProfilePost::create([
            'profile_id' => $otherProfile->id,
            'caption' => 'Not Layla\'s post.',
        ]);

        $visitor = Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-2',
            'name' => 'Someone',
        ]);

        $this->actingAs($visitor, 'visitor')
            ->post("/@layla/posts/{$post->id}/comment", ['body' => 'Wrong profile.'])
            ->assertNotFound();
    }

    // Enquiries

    public function test_a_visitor_can_send_an_enquiry(): void
    {
        $user = $this->publishedUser();

        $this->post('/@layla/inquiry', [
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'message' => 'I would like to talk about a project.',
        ])->assertRedirect();

        $this->assertDatabaseHas('profile_inquiries', [
            'profile_id' => $user->current_profile_id,
            'email' => 'rami@example.com',
        ]);
    }

    public function test_an_enquiry_needs_a_message(): void
    {
        $this->publishedUser();

        $this->post('/@layla/inquiry', [
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
        ])->assertSessionHasErrors('message');
    }

    // Reviews

    public function test_a_new_review_is_held_back_until_it_is_published(): void
    {
        $user = $this->publishedUser();

        $this->post('/@layla/review', [
            'author_name' => 'Rami Nassar',
            'rating' => 5,
            'comment' => 'Excellent to work with.',
        ])->assertRedirect();

        $this->assertDatabaseHas('profile_reviews', [
            'profile_id' => $user->current_profile_id,
            'is_published' => false,
        ]);

        // Unapproved reviews must not reach the public page.
        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('reviews.total', 0));
    }

    public function test_published_reviews_are_summarised(): void
    {
        $user = $this->publishedUser();

        foreach ([5, 5, 3] as $rating) {
            ProfileReview::create([
                'profile_id' => $user->current_profile_id,
                'author_name' => 'Visitor',
                'rating' => $rating,
                'comment' => 'A comment.',
                'is_published' => true,
            ]);
        }

        $this->get('/@layla')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('reviews.total', 3)
                ->where('reviews.average', 4.3)
                ->where('reviews.distribution.5', 2)
                ->where('reviews.distribution.3', 1)
                ->where('reviews.distribution.1', 0)
            );
    }

    public function test_a_rating_outside_one_to_five_is_rejected(): void
    {
        $this->publishedUser();

        $this->post('/@layla/review', [
            'author_name' => 'Rami Nassar',
            'rating' => 9,
            'comment' => 'Excellent to work with.',
        ])->assertSessionHasErrors('rating');
    }
}
