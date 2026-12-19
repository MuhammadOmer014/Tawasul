<?php

namespace Tests\Feature\Owner;

use App\Models\Profile;
use App\Models\ProfileLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileContentTest extends TestCase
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

    /**
     * A whole week, closed unless told otherwise.
     *
     * @param  array<int, array<string, mixed>>  $overrides
     * @return array<int, array<string, mixed>>
     */
    private function week(array $overrides = []): array
    {
        $days = [];

        foreach (range(0, 6) as $day) {
            $days[] = $overrides[$day] ?? ['day' => $day, 'is_closed' => '1'];
        }

        return $days;
    }

    public function test_the_editor_offers_every_day_of_the_week(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->get("/my/profiles/{$profile->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('hours', 7)
                ->where('hours.0.name', 'Monday')
                // Nothing set yet, so every day reads as closed.
                ->where('hours.0.isClosed', true)
            );
    }

    public function test_opening_hours_are_saved_for_the_week(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->put("/my/profiles/{$profile->id}/hours", [
                'days' => $this->week([
                    0 => ['day' => 0, 'opens_at' => '09:00', 'closes_at' => '17:00'],
                    1 => ['day' => 1, 'opens_at' => '10:00', 'closes_at' => '16:30'],
                ]),
            ])
            ->assertRedirect();

        $monday = $profile->hours()->where('day', 0)->firstOrFail();

        $this->assertFalse($monday->is_closed);
        $this->assertSame('09:00:00', $monday->opens_at);
        $this->assertSame('17:00:00', $monday->closes_at);

        $this->assertTrue($profile->hours()->where('day', 6)->firstOrFail()->is_closed);
    }

    public function test_saving_hours_twice_updates_rather_than_duplicates(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        foreach (['09:00', '11:00'] as $opens) {
            $this->actingAs($user)->put("/my/profiles/{$profile->id}/hours", [
                'days' => $this->week([
                    0 => ['day' => 0, 'opens_at' => $opens, 'closes_at' => '17:00'],
                ]),
            ]);
        }

        $this->assertSame(7, $profile->hours()->count());
        $this->assertSame('11:00:00', $profile->hours()->where('day', 0)->value('opens_at'));
    }

    public function test_a_closing_time_must_come_after_the_opening_one(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->put("/my/profiles/{$profile->id}/hours", [
                'days' => $this->week([
                    0 => ['day' => 0, 'opens_at' => '17:00', 'closes_at' => '09:00'],
                ]),
            ])
            ->assertSessionHasErrors('days.0.closes_at');
    }

    public function test_a_day_with_no_times_is_closed_whatever_the_box_says(): void
    {
        // Otherwise the card could claim to be open with nothing to show.
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->put("/my/profiles/{$profile->id}/hours", [
            'days' => $this->week([
                0 => ['day' => 0, 'is_closed' => '0'],
            ]),
        ]);

        $this->assertTrue($profile->hours()->where('day', 0)->firstOrFail()->is_closed);
    }

    public function test_hours_reach_the_public_card(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->put("/my/profiles/{$profile->id}/hours", [
            'days' => $this->week([
                0 => ['day' => 0, 'opens_at' => '09:00', 'closes_at' => '17:00'],
            ]),
        ]);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page
                ->where('hours.0.day', 'Monday')
                ->where('hours.0.summary', '9:00 AM – 5:00 PM')
                ->where('hours.0.isClosed', false)
            );
    }

    public function test_a_custom_link_carries_its_own_name(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->post("/my/profiles/{$profile->id}/links", [
            'platform' => 'custom',
            'label' => 'Book a table',
            'url' => 'https://example.com/book',
        ])->assertRedirect();

        $this->assertSame('Book a table', ProfileLink::firstOrFail()->displayLabel());
    }

    public function test_two_links_can_share_a_platform(): void
    {
        // The old unique index allowed one row per platform, which ruled out
        // a second shop, channel or plain link.
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        foreach (['First', 'Second'] as $label) {
            $this->actingAs($user)->post("/my/profiles/{$profile->id}/links", [
                'platform' => 'custom',
                'label' => $label,
                'url' => 'https://example.com/'.mb_strtolower($label),
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(2, ProfileLink::count());
    }

    public function test_media_can_be_filed_under_a_category(): void
    {
        Storage::fake('public');

        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->post("/my/profiles/{$profile->id}/media", [
            'title' => 'Front of house',
            'type' => 'image',
            'category' => 'Interiors',
            'upload' => UploadedFile::fake()->image('shot.jpg'),
        ])->assertRedirect();

        $this->assertSame('Interiors', $profile->media()->firstOrFail()->category);
    }

    public function test_categories_already_used_are_offered_back(): void
    {
        Storage::fake('public');

        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        foreach (['Interiors', 'Interiors', 'Menus'] as $category) {
            $this->actingAs($user)->post("/my/profiles/{$profile->id}/media", [
                'title' => 'Shot',
                'type' => 'image',
                'category' => $category,
                'upload' => UploadedFile::fake()->image('shot.jpg'),
            ]);
        }

        $this->actingAs($user)
            ->get("/my/profiles/{$profile->id}")
            ->assertInertia(fn ($page) => $page->where('categories', ['Interiors', 'Menus']));
    }

    public function test_another_owners_hours_cannot_be_changed(): void
    {
        $mine = $this->owner();

        $theirs = User::factory()->create(['username' => 'omar']);
        $theirs->completeOnboarding();
        $theirProfile = $theirs->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Omar Aziz',
        ]);

        $this->actingAs($mine)
            ->put("/my/profiles/{$theirProfile->id}/hours", ['days' => $this->week()])
            ->assertForbidden();

        $this->assertSame(0, $theirProfile->hours()->count());
    }

    public function test_a_platform_outside_the_list_is_refused(): void
    {
        // The key names the icon the public page renders, so free text would
        // show up as a link with nothing beside it.
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", [
                'platform' => 'myspace',
                'url' => 'https://myspace.com/layla',
            ])
            ->assertSessionHasErrors('platform');

        $this->assertSame(0, ProfileLink::count());
    }

    public function test_a_custom_link_has_to_be_named(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", [
                'platform' => 'custom',
                'url' => 'https://example.com/book',
            ])
            ->assertSessionHasErrors('label');

        $this->assertSame(0, ProfileLink::count());
    }

    public function test_a_named_platform_needs_no_label(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", [
                'platform' => 'linkedin',
                'url' => 'https://linkedin.com/in/layla',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('LinkedIn', ProfileLink::firstOrFail()->displayLabel());
    }

    public function test_the_editor_offers_the_platforms_to_choose_from(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->get("/my/profiles/{$profile->id}")
            ->assertInertia(fn ($page) => $page
                ->where('platforms.0.value', 'website')
                ->where('platforms.0.label', 'Website')
            );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3?: string}>
     */
    public static function typedLinks(): array
    {
        return [
            'username' => ['instagram', 'layla.haddad', 'https://instagram.com/layla.haddad'],
            'username with an @' => ['tiktok', '@layla', 'https://tiktok.com/@layla'],
            'linkedin username' => ['linkedin', 'layla-haddad', 'https://linkedin.com/in/layla-haddad'],
            'youtube handle' => ['youtube', '@layla', 'https://youtube.com/@layla'],
            'pasted link' => ['instagram', 'https://www.instagram.com/layla/', 'https://www.instagram.com/layla/'],
            'pasted without https' => ['facebook', 'facebook.com/layla', 'https://facebook.com/layla'],
            'facebook id' => ['facebook', 'https://facebook.com/profile.php?id=12', 'https://facebook.com/profile.php?id=12'],
            'old name of x' => ['x', 'https://twitter.com/layla', 'https://twitter.com/layla'],
            'local number' => ['whatsapp', '0151 234 567 89', 'https://wa.me/4915123456789', 'DE'],
            'number with a plus' => ['whatsapp', '+971 50 123 4567', 'https://wa.me/971501234567', 'DE'],
            'number with 00' => ['whatsapp', '00971501234567', 'https://wa.me/971501234567'],
            'number with a trunk zero' => ['whatsapp', '+49 (0)151 23456789', 'https://wa.me/4915123456789'],
            'plus left off' => ['whatsapp', '971501234567', 'https://wa.me/971501234567', 'AE'],
            'whatsapp link' => ['whatsapp', 'wa.me/971501234567', 'https://wa.me/971501234567'],
            'website without https' => ['website', 'example.com', 'https://example.com'],
        ];
    }

    #[DataProvider('typedLinks')]
    public function test_what_is_typed_becomes_a_link(string $platform, string $typed, string $url, ?string $country = null): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", ['platform' => $platform, 'url' => $typed, 'country' => $country])
            ->assertSessionHasNoErrors();

        $this->assertSame($url, ProfileLink::firstOrFail()->url);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function unusableLinks(): array
    {
        return [
            'another site' => ['instagram', 'https://facebook.com/layla'],
            'a lookalike site' => ['instagram', 'https://notinstagram.com/layla'],
            'the site but nobody on it' => ['instagram', 'https://instagram.com/'],
            'spaces' => ['instagram', 'layla haddad'],
            'a script' => ['website', 'javascript://example.com/%0Aalert(1)'],
            'not a site' => ['website', 'layla'],
            'a name for a number' => ['whatsapp', 'layla'],
            'too short a number' => ['whatsapp', '+49 12'],
            'a local number with no country' => ['whatsapp', '0151 23456789'],
        ];
    }

    #[DataProvider('unusableLinks')]
    public function test_what_cannot_become_a_link_is_refused(string $platform, string $typed): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", ['platform' => $platform, 'url' => $typed])
            ->assertSessionHasErrors('url');

        $this->assertSame(0, ProfileLink::count());
    }
}
