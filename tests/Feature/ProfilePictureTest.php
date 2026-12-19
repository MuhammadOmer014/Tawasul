<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use App\Support\AvatarCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProfilePictureTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->owner = User::factory()->create(['username' => 'layla']);
        $this->profile = Profile::create([
            'user_id' => $this->owner->id,
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
        ]);
    }

    private function save(array $data): TestResponse
    {
        return $this->actingAs($this->owner)
            ->from("/my/profiles/{$this->profile->id}")
            ->post("/my/profiles/{$this->profile->id}/avatar", $data);
    }

    public function test_the_editor_offers_the_onboarding_gallery(): void
    {
        $this->actingAs($this->owner)
            ->get("/my/profiles/{$this->profile->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('avatarGallery', count(AvatarCatalogue::styles()))
                ->where('avatarBackgrounds', AvatarCatalogue::backgrounds())
                ->where('profile.avatar.uploadedUrl', null));
    }

    public function test_a_drawn_avatar_replaces_a_photo_and_the_photo_file_goes(): void
    {
        $this->save(['source' => 'upload', 'avatar' => UploadedFile::fake()->image('me.jpg')])
            ->assertSessionHasNoErrors();

        $photo = $this->profile->fresh()->avatar_path;
        Storage::disk('public')->assertExists($photo);

        $style = AvatarCatalogue::styles()[0];
        $seed = AvatarCatalogue::seeds()[0];
        $colour = AvatarCatalogue::backgrounds()[0];

        $this->save([
            'source' => 'gallery',
            'avatar_style' => $style,
            'avatar_seed' => $seed,
            'avatar_background' => $colour,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $profile = $this->profile->fresh();
        $this->assertNull($profile->avatar_path);
        $this->assertSame([$style, $seed, $colour], [$profile->avatar_style, $profile->avatar_seed, $profile->avatar_background]);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_changing_only_the_colour_keeps_the_photo(): void
    {
        $this->save(['source' => 'upload', 'avatar' => UploadedFile::fake()->image('me.jpg')]);
        $photo = $this->profile->fresh()->avatar_path;

        $this->save(['source' => 'keep', 'avatar_background' => AvatarCatalogue::backgrounds()[1]])
            ->assertSessionHasNoErrors();

        $this->assertSame($photo, $this->profile->fresh()->avatar_path);
        Storage::disk('public')->assertExists($photo);
    }

    public function test_the_picture_can_be_removed_back_to_the_initial(): void
    {
        $this->save(['source' => 'gallery', 'avatar_style' => AvatarCatalogue::styles()[0], 'avatar_seed' => AvatarCatalogue::seeds()[0]]);

        $this->save(['source' => 'none'])->assertSessionHasNoErrors();

        $this->assertNull($this->profile->fresh()->avatarUrl());
    }

    public function test_only_catalogue_avatars_and_real_images_are_accepted(): void
    {
        $this->save(['source' => 'gallery', 'avatar_style' => 'made-up', 'avatar_seed' => 'x'])
            ->assertSessionHasErrors(['avatar_style', 'avatar_seed']);

        $this->save(['source' => 'upload'])->assertSessionHasErrors('avatar');

        $this->save(['source' => 'upload', 'avatar' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('avatar');
    }

    public function test_nobody_else_can_change_the_picture(): void
    {
        $this->actingAs(User::factory()->create())
            ->post("/my/profiles/{$this->profile->id}/avatar", ['source' => 'none'])
            ->assertForbidden();
    }
}
