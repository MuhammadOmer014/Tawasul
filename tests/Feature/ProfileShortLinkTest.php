<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfileInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A profile's own link, /P/{code}, shows that profile and keeps every action
 * on it, even when the owner has made a different profile current.
 */
class ProfileShortLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * An owner with two profiles; the first is current.
     *
     * @return array{0: Profile, 1: Profile}
     */
    private function profiles(): array
    {
        $user = User::factory()->create(['username' => 'layla']);

        $current = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $other = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Cedar Hotel',
        ]);

        $user->forceFill(['current_profile_id' => $current->id])->save();

        return [$current, $other];
    }

    public function test_the_link_is_the_profiles_own_code(): void
    {
        [$current] = $this->profiles();

        $this->assertSame(url("/P/{$current->code}"), $current->publicUrl());
    }

    public function test_a_profile_that_is_not_current_shows_itself(): void
    {
        [, $other] = $this->profiles();

        $this->get($other->publicUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/profile')
                ->where('profile.name', 'Cedar Hotel')
                ->where('profile.key', ['via' => 'code', 'value' => $other->code])
                ->where('profile.vcardUrl', url("/P/{$other->code}/vcard")));

        // The handle still shows whichever profile is current.
        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page
                ->where('profile.name', 'Layla Haddad')
                ->where('profile.key', ['via' => 'handle', 'value' => 'layla']));
    }

    public function test_the_code_is_matched_regardless_of_case(): void
    {
        [, $other] = $this->profiles();

        $this->get('/P/'.strtoupper($other->code))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profile.name', 'Cedar Hotel'));
    }

    public function test_an_unknown_or_hidden_profile_is_not_found(): void
    {
        [, $other] = $this->profiles();
        $other->forceFill(['is_active' => false])->save();

        $this->get('/P/nosuchcode')->assertNotFound();
        $this->get($other->publicUrl())->assertNotFound();
    }

    public function test_an_enquiry_sent_through_the_link_goes_to_that_profile(): void
    {
        [$current, $other] = $this->profiles();

        $this->post("/P/{$other->code}/inquiry", [
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'message' => 'Do you have a room free on Friday?',
        ])->assertRedirect();

        $this->assertSame(1, ProfileInquiry::where('profile_id', $other->id)->count());
        $this->assertSame(0, ProfileInquiry::where('profile_id', $current->id)->count());
    }

    public function test_the_other_pages_stay_on_that_profile(): void
    {
        [, $other] = $this->profiles();

        $this->get("/P/{$other->code}/book")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/booking')
                ->where('profile.name', 'Cedar Hotel')
                ->where('profile.key.via', 'code'));

        $this->get("/P/{$other->code}/polls")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profile.key.via', 'code'));

        $this->get("/P/{$other->code}/vcard")
            ->assertOk()
            ->assertSee('FN:Cedar Hotel')
            ->assertSee('URL:'.url("/P/{$other->code}"));
    }

    public function test_lower_case_p_is_still_a_page_not_a_profile(): void
    {
        [, $other] = $this->profiles();

        $this->get("/p/{$other->code}")->assertNotFound();
    }
}
