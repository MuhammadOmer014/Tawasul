<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use App\Support\CoverCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProfileCoverTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(array $data): TestResponse
    {
        return $this->actingAs($this->owner)
            ->from("/my/profiles/{$this->profile->id}")
            ->post("/my/profiles/{$this->profile->id}/cover", $data);
    }

    public function test_the_editor_offers_the_designs(): void
    {
        $this->actingAs($this->owner)
            ->get("/my/profiles/{$this->profile->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('coverDesigns', count(CoverCatalogue::keys()))
                ->where('profile.coverUrl', null)
                ->where('profile.coverPreset', null));
    }

    public function test_a_design_replaces_a_photo_and_the_photo_file_goes(): void
    {
        $this->save(['source' => 'upload', 'cover' => UploadedFile::fake()->image('cover.jpg', 1500, 500)])
            ->assertSessionHasNoErrors();

        $photo = $this->profile->fresh()->cover_path;
        Storage::disk('public')->assertExists($photo);

        $design = CoverCatalogue::keys()[0];

        $this->save(['source' => 'preset', 'cover_preset' => $design])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $profile = $this->profile->fresh();
        $this->assertNull($profile->cover_path);
        $this->assertSame($design, $profile->cover_preset);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_a_photo_replaces_a_design(): void
    {
        $this->save(['source' => 'preset', 'cover_preset' => CoverCatalogue::keys()[1]]);

        $this->save(['source' => 'upload', 'cover' => UploadedFile::fake()->image('cover.jpg')])
            ->assertSessionHasNoErrors();

        $profile = $this->profile->fresh();
        $this->assertNull($profile->cover_preset);
        Storage::disk('public')->assertExists($profile->cover_path);
    }

    public function test_the_cover_can_be_removed(): void
    {
        $this->save(['source' => 'upload', 'cover' => UploadedFile::fake()->image('cover.jpg')]);
        $photo = $this->profile->fresh()->cover_path;

        $this->save(['source' => 'none'])->assertSessionHasNoErrors();

        $profile = $this->profile->fresh();
        $this->assertNull($profile->cover_path);
        $this->assertNull($profile->cover_preset);
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_only_catalogue_designs_and_real_images_are_accepted(): void
    {
        $this->save(['source' => 'preset', 'cover_preset' => 'made-up'])
            ->assertSessionHasErrors('cover_preset');

        $this->save(['source' => 'upload'])->assertSessionHasErrors('cover');

        $this->save(['source' => 'upload', 'cover' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('cover');
    }

    public function test_nobody_else_can_change_the_cover(): void
    {
        $this->actingAs(User::factory()->create())
            ->post("/my/profiles/{$this->profile->id}/cover", ['source' => 'none'])
            ->assertForbidden();
    }
}
