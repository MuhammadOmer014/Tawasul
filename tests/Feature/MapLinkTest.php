<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use App\Support\MapLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapLinkTest extends TestCase
{
    use RefreshDatabase;

    private function owner(?string $location = null): User
    {
        $user = User::factory()->create(['username' => 'layla']);
        $user->completeOnboarding();

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
            'location' => $location,
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    public function test_an_address_produces_a_link_for_each_provider(): void
    {
        $maps = MapLinks::for('Business Bay, Dubai');

        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=Business%20Bay%2C%20Dubai',
            $maps['google'],
        );
        $this->assertSame(
            'https://maps.apple.com/?q=Business%20Bay%2C%20Dubai',
            $maps['apple'],
        );
    }

    public function test_a_multiline_address_is_folded_onto_one_line(): void
    {
        // A raw newline would end the query string early on some clients.
        $maps = MapLinks::for("Level 12\nTower One\nDubai");

        $this->assertStringNotContainsString('%0A', $maps['google']);
        $this->assertStringContainsString('Level%2012%20Tower%20One%20Dubai', $maps['google']);
    }

    public function test_nothing_to_look_up_produces_no_links(): void
    {
        $this->assertNull(MapLinks::for(null));
        $this->assertNull(MapLinks::for('   '));
    }

    public function test_the_cards_location_carries_its_maps(): void
    {
        $this->owner('Business Bay, Dubai');

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page
                ->where('profile.maps.google', MapLinks::google('Business Bay, Dubai'))
                ->where('profile.maps.apple', MapLinks::apple('Business Bay, Dubai'))
            );
    }

    public function test_a_card_without_a_location_carries_none(): void
    {
        $this->owner();

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page->where('profile.maps', null));
    }

    public function test_an_address_contact_is_mapped_and_others_are_not(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $profile->contacts()->create([
            'type' => 'address',
            'label' => 'Showroom',
            'value' => 'Sheikh Zayed Road, Dubai',
            'position' => 0,
        ]);

        $profile->contacts()->create([
            'type' => 'email',
            'label' => 'Sales',
            'value' => 'sales@example.com',
            'position' => 1,
        ]);

        $this->get('/@layla')
            ->assertInertia(fn ($page) => $page
                ->has('contacts', 2)
                ->where('contacts.0.maps.apple', MapLinks::apple('Sheikh Zayed Road, Dubai'))
                // An email has nowhere to open.
                ->where('contacts.1.maps', null)
            );
    }

    public function test_the_editor_shows_the_map_link_for_an_address(): void
    {
        // The owner needs to see it before a visitor does; until now it only
        // appeared on the public card.
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $profile->contacts()->create([
            'type' => 'address',
            'value' => 'Business Bay, Dubai',
            'position' => 0,
        ]);

        $this->actingAs($user)
            ->get("/my/profiles/{$profile->id}")
            ->assertInertia(fn ($page) => $page
                ->where('contacts.0.maps.google', MapLinks::google('Business Bay, Dubai'))
            );
    }

    public function test_directions_start_from_the_visitor_and_prefer_the_exact_pin(): void
    {
        $directions = MapLinks::directions('Dubai', 25.1972, 55.2744);

        // No origin: the maps app routes from wherever the phone is.
        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=25.1972000%2C55.2744000', $directions['google']);
        $this->assertSame('https://maps.apple.com/?daddr=25.1972000%2C55.2744000', $directions['apple']);
        $this->assertStringContainsString('output=embed', $directions['embed']);
        $this->assertTrue($directions['pinned']);
    }

    public function test_without_a_pin_directions_lead_to_the_written_address(): void
    {
        $directions = MapLinks::directions('Business Bay, Dubai', null, null);

        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=Business%20Bay%2C%20Dubai', $directions['google']);
        $this->assertFalse($directions['pinned']);
        $this->assertNull(MapLinks::directions(null, null, null));
    }

    public function test_the_owner_can_pin_their_location_and_the_card_routes_to_it(): void
    {
        $owner = $this->owner('Dubai');
        $profile = $owner->currentProfile;

        $this->actingAs($owner)
            ->patch("/my/profiles/{$profile->id}", [
                'name' => 'Layla Haddad',
                'location' => 'Dubai',
                'latitude' => '25.1972',
                'longitude' => '55.2744',
                // The form always sends the box; absent would hide the card.
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(25.1972, $profile->fresh()->latitude);

        $this->get('/@layla')->assertInertia(fn ($page) => $page
            ->where('profile.directions.pinned', true)
            ->where('profile.directions.google', fn (string $url) => str_contains($url, 'destination=25.1972000%2C55.2744000')));
    }

    public function test_a_pin_needs_both_halves_and_sensible_values(): void
    {
        $owner = $this->owner();
        $profile = $owner->currentProfile;

        $this->actingAs($owner)
            ->patch("/my/profiles/{$profile->id}", ['name' => 'Layla', 'latitude' => '25.2'])
            ->assertSessionHasErrors('longitude');

        $this->actingAs($owner)
            ->patch("/my/profiles/{$profile->id}", ['name' => 'Layla', 'latitude' => '125', 'longitude' => '55'])
            ->assertSessionHasErrors('latitude');
    }

    public function test_the_directions_page_carries_the_pin_and_hand_off_links(): void
    {
        $owner = $this->owner('Downtown Dubai');
        $owner->currentProfile->forceFill(['latitude' => 25.1972, 'longitude' => 55.2744])->save();

        $this->get('/@layla/directions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/directions')
                ->where('destination.latitude', 25.1972)
                ->where('destination.pinned', true)
                ->where('links.google', fn (string $url) => str_contains($url, '/maps/dir/')));
    }

    public function test_a_card_with_nowhere_to_go_has_no_directions_page(): void
    {
        $this->owner();

        $this->get('/@layla/directions')->assertNotFound();
    }
}
