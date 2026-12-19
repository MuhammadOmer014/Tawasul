<?php

namespace Tests\Feature\Owner;

use App\Models\Profile;
use App\Models\ProfileContact;
use App\Models\ProfileLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A finished account with one profile.
     */
    private function owner(): User
    {
        $user = User::factory()->create();
        $user->completeOnboarding();

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    public function test_the_list_shows_only_your_own_profiles(): void
    {
        $user = $this->owner();
        $this->owner();

        $this->actingAs($user)
            ->get('/my/profiles')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('owner/profiles/index')
                ->has('profiles', 1)
                ->where('profiles.0.isCurrent', true)
            );
    }

    public function test_someone_elses_profile_is_forbidden(): void
    {
        $mine = $this->owner();
        $theirs = $this->owner();

        $other = $theirs->profiles()->firstOrFail();

        $this->actingAs($mine)->get("/my/profiles/{$other->id}")->assertForbidden();

        $this->actingAs($mine)
            ->patch("/my/profiles/{$other->id}", [
                'name' => 'Hijacked',
                'type' => 'personal',
            ])
            ->assertForbidden();

        $this->assertSame('Layla Haddad', $other->refresh()->name);
    }

    public function test_details_can_be_saved(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->patch("/my/profiles/{$profile->id}", [
                'name' => 'Layla H.',
                'title' => 'Design Lead',
                'about' => 'Ten years of product work.',
                'email' => 'layla@example.com',
                'phone_country' => 'AE',
                'phone_number' => '50 123 4567',
                'is_available' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $profile->refresh();

        $this->assertSame('Layla H.', $profile->name);
        $this->assertSame('Design Lead', $profile->title);
        $this->assertTrue($profile->is_available);
    }

    public function test_an_unchecked_box_switches_the_flag_off(): void
    {
        // An unticked checkbox is simply absent, which must not read as
        // "leave it alone".
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();
        $profile->forceFill(['is_available' => true])->save();

        $this->actingAs($user)
            ->patch("/my/profiles/{$profile->id}", [
                'name' => 'Layla Haddad',
            ]);

        $this->assertFalse($profile->refresh()->is_available);
    }

    public function test_a_profile_can_be_created_and_put_on_the_card(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->post('/my/profiles', [
                'name' => 'Side Project',
                'type' => 'business',
            ])
            ->assertRedirect();

        $created = $user->profiles()->where('name', 'Side Project')->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$created->id}/current")
            ->assertRedirect();

        $this->assertSame($created->id, $user->refresh()->current_profile_id);
    }

    public function test_the_only_profile_cannot_be_deleted(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->delete("/my/profiles/{$profile->id}")
            ->assertSessionHas('error');

        $this->assertSame(1, $user->profiles()->count());
    }

    public function test_deleting_the_current_profile_hands_the_card_to_another(): void
    {
        $user = $this->owner();
        $first = $user->profiles()->firstOrFail();

        $second = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Second',
        ]);

        $this->actingAs($user)
            ->delete("/my/profiles/{$first->id}")
            ->assertRedirect();

        $this->assertSame($second->id, $user->refresh()->current_profile_id);
        $this->assertSame(1, $user->profiles()->count());
    }

    public function test_links_can_be_added_and_removed(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/links", [
                'platform' => 'linkedin',
                'url' => 'https://linkedin.com/in/layla',
            ])
            ->assertRedirect();

        $link = ProfileLink::firstOrFail();
        $this->assertSame($profile->id, $link->profile_id);

        $this->actingAs($user)
            ->delete("/my/profiles/{$profile->id}/links/{$link->id}")
            ->assertRedirect();

        $this->assertSame(0, ProfileLink::count());
    }

    public function test_a_link_from_another_profile_cannot_be_removed(): void
    {
        $mine = $this->owner();
        $theirs = $this->owner();

        $myProfile = $mine->profiles()->firstOrFail();
        $theirProfile = $theirs->profiles()->firstOrFail();

        $link = $theirProfile->links()->create([
            'platform' => 'x',
            'url' => 'https://x.com/someone',
            'position' => 0,
        ]);

        $this->actingAs($mine)
            ->delete("/my/profiles/{$myProfile->id}/links/{$link->id}")
            ->assertNotFound();

        $this->assertSame(1, ProfileLink::count());
    }

    public function test_contact_details_repeat(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        foreach (['work@example.com', 'home@example.com'] as $value) {
            $this->actingAs($user)->post("/my/profiles/{$profile->id}/contacts", [
                'type' => 'email',
                'label' => 'Email',
                'value' => $value,
            ]);
        }

        $this->assertSame(2, ProfileContact::count());
    }

    public function test_a_contact_email_has_to_look_like_one(): void
    {
        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)
            ->post("/my/profiles/{$profile->id}/contacts", [
                'type' => 'email',
                'value' => 'not-an-email',
            ])
            ->assertSessionHasErrors('value');

        $this->assertSame(0, ProfileContact::count());
    }

    public function test_an_image_upload_replaces_the_previous_file(): void
    {
        Storage::fake('public');

        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->post("/my/profiles/{$profile->id}/image", [
            'kind' => 'avatar',
            'image' => UploadedFile::fake()->image('first.jpg'),
        ]);

        $first = $profile->refresh()->avatar_path;
        $this->assertNotNull($first);
        Storage::disk('public')->assertExists($first);

        $this->actingAs($user)->post("/my/profiles/{$profile->id}/image", [
            'kind' => 'avatar',
            'image' => UploadedFile::fake()->image('second.jpg'),
        ]);

        // The old file goes, so abandoned uploads do not pile up.
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($profile->refresh()->avatar_path);
    }

    public function test_media_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');

        $user = $this->owner();
        $profile = $user->profiles()->firstOrFail();

        $this->actingAs($user)->post("/my/profiles/{$profile->id}/media", [
            'title' => 'Case study',
            'type' => 'file',
            'upload' => UploadedFile::fake()->create('case.pdf', 120),
        ])->assertRedirect();

        $medium = $profile->media()->firstOrFail();
        $this->assertSame('PDF', $medium->extension);
        Storage::disk('public')->assertExists($medium->path);

        $this->actingAs($user)
            ->delete("/my/profiles/{$profile->id}/media/{$medium->id}")
            ->assertRedirect();

        Storage::disk('public')->assertMissing($medium->path);
        $this->assertSame(0, $profile->media()->count());
    }
}
