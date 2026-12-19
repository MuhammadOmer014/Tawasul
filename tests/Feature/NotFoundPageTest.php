<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use App\Support\SocialPlatforms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    private function profile(bool $active = true): Profile
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = Profile::create([
            'user_id' => $user->id, 'code' => 'abcd1234', 'type' => 'business',
            'name' => 'Layla Haddad', 'is_active' => $active,
        ]);
        $profile->links()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/layla', 'position' => 0]);
        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $profile;
    }

    public function test_a_dead_page_under_a_profile_shows_its_social_links(): void
    {
        $this->profile();

        foreach (['/P/abcd1234/nope', '/P/ABCD1234/nope', '/@layla/nope'] as $address) {
            $this->get($address)
                ->assertNotFound()
                ->assertSee('Follow me')
                ->assertSee('https://instagram.com/layla');
        }
    }

    public function test_a_dead_link_followed_from_a_profile_shows_its_social_links(): void
    {
        $this->profile();

        $this->get('/nope', ['referer' => url('/P/abcd1234')])
            ->assertNotFound()
            ->assertSee('https://instagram.com/layla');

        $this->get('/nope', ['referer' => 'https://elsewhere.example/P/abcd1234'])
            ->assertNotFound()
            ->assertDontSee('Follow me');
    }

    public function test_nobodys_links_show_when_no_profile_is_involved(): void
    {
        $this->profile();

        $this->get('/nope')->assertNotFound()->assertDontSee('Follow me');
        $this->get('/P/unknown1')->assertNotFound()->assertDontSee('Follow me');
        $this->get('/@nobody')->assertNotFound()->assertDontSee('Follow me');
    }

    public function test_a_profile_switched_off_keeps_its_links_to_itself(): void
    {
        $this->profile(active: false);

        $this->get('/P/abcd1234')->assertNotFound()->assertDontSee('instagram.com/layla');
        $this->get('/@layla/nope')->assertNotFound()->assertDontSee('instagram.com/layla');
    }

    public function test_every_platform_has_an_icon_of_its_own(): void
    {
        $logos = json_decode((string) file_get_contents(resource_path('icons/social.json')), true);

        // Drawn as line icons rather than logos.
        $lines = ['website', 'linkedin', 'instagram', 'facebook', 'youtube', 'github', 'custom'];

        $this->assertEqualsCanonicalizing(SocialPlatforms::keys(), [...array_keys($logos), ...$lines]);
    }
}
