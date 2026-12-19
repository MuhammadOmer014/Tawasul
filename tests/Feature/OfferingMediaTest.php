<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\ProfileOffering;
use App\Models\User;
use App\Support\VideoLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OfferingMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->owner = User::factory()->create(['username' => 'layla']);
        $this->owner->completeOnboarding();

        $this->profile = $this->owner->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'business',
            'name' => 'Layla Haddad',
        ]);

        $this->owner->forceFill(['current_profile_id' => $this->profile->id])->save();
    }

    private function product(array $attributes = []): ProfileOffering
    {
        return $this->profile->offerings()->create([
            'type' => 'product',
            'name' => 'Gift box',
            'is_active' => true,
            ...$attributes,
        ]);
    }

    private function save(ProfileOffering $offering, array $data): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->owner)->post("/my/shop/{$offering->id}", [
            'name' => $offering->name,
            'is_active' => '1',
            ...$data,
        ]);
    }

    public function test_a_new_product_takes_several_pictures_and_a_video(): void
    {
        $this->actingAs($this->owner)->post('/my/shop', [
            'type' => 'product',
            'name' => 'Gift box',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('main.jpg'),
            'images' => [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
            ],
            'video' => UploadedFile::fake()->create('clip.mp4', 900, 'video/mp4'),
        ])->assertSessionHasNoErrors();

        $product = $this->profile->offerings()->sole();

        $this->assertCount(2, $product->gallery);
        $this->assertNotNull($product->video_path);
        Storage::disk('public')->assertExists([...$product->gallery, $product->video_path]);

        $media = $product->media();
        $this->assertSame(['image', 'image', 'image', 'file'], array_column($media, 'type'));
    }

    public function test_pictures_are_added_and_removed_on_update(): void
    {
        Storage::disk('public')->put('offerings/gallery/a.jpg', 'a');
        Storage::disk('public')->put('offerings/gallery/b.jpg', 'b');
        $product = $this->product(['gallery' => ['offerings/gallery/a.jpg', 'offerings/gallery/b.jpg']]);

        $this->save($product, [
            'remove_gallery' => ['offerings/gallery/a.jpg', 'somebody/else.jpg'],
            'images' => [UploadedFile::fake()->image('c.jpg')],
        ])->assertSessionHasNoErrors();

        $gallery = $product->fresh()->gallery;

        $this->assertCount(2, $gallery);
        $this->assertSame('offerings/gallery/b.jpg', $gallery[0]);
        Storage::disk('public')->assertMissing('offerings/gallery/a.jpg');
        Storage::disk('public')->assertExists($gallery[1]);
    }

    public function test_a_product_holds_at_most_ten_pictures(): void
    {
        $paths = array_map(fn (int $i): string => "offerings/gallery/{$i}.jpg", range(1, 8));
        $product = $this->product(['image_path' => 'offerings/main.jpg', 'gallery' => $paths]);

        $this->save($product, [
            'images' => [
                UploadedFile::fake()->image('x.jpg'),
                UploadedFile::fake()->image('y.jpg'),
            ],
        ])->assertSessionHasErrors('images');

        $this->assertCount(8, $product->fresh()->gallery);

        // Room for exactly one more.
        $this->save($product, [
            'images' => [UploadedFile::fake()->image('x.jpg')],
        ])->assertSessionHasNoErrors();

        $this->assertCount(9, $product->fresh()->gallery);
    }

    public function test_a_youtube_link_is_shown_as_a_private_embed(): void
    {
        $product = $this->product();

        $this->save($product, ['video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            ['type' => 'embed', 'url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            $product->fresh()->video(),
        );
    }

    public function test_other_links_are_refused(): void
    {
        $product = $this->product();

        $this->save($product, ['video_url' => 'https://example.com/movie.mp4'])
            ->assertSessionHasErrors('video_url');

        $this->assertNull($product->fresh()->video_url);
    }

    public function test_a_link_replaces_an_uploaded_video_and_its_file(): void
    {
        Storage::disk('public')->put('offerings/videos/old.mp4', 'v');
        $product = $this->product(['video_path' => 'offerings/videos/old.mp4']);

        $this->save($product, ['video_url' => 'https://vimeo.com/76979871'])
            ->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertNull($product->video_path);
        $this->assertSame('https://player.vimeo.com/video/76979871', $product->video()['url'] ?? null);
        Storage::disk('public')->assertMissing('offerings/videos/old.mp4');
    }

    public function test_the_video_can_be_removed(): void
    {
        Storage::disk('public')->put('offerings/videos/old.mp4', 'v');
        $product = $this->product(['video_path' => 'offerings/videos/old.mp4']);

        $this->save($product, ['remove_video' => '1'])->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->video());
        Storage::disk('public')->assertMissing('offerings/videos/old.mp4');
    }

    public function test_only_video_files_are_accepted(): void
    {
        $product = $this->product();

        $this->save($product, [
            'video' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('video');
    }

    public function test_deleting_a_product_clears_its_files(): void
    {
        Storage::disk('public')->put('offerings/gallery/a.jpg', 'a');
        Storage::disk('public')->put('offerings/videos/v.mp4', 'v');
        $product = $this->product([
            'gallery' => ['offerings/gallery/a.jpg'],
            'video_path' => 'offerings/videos/v.mp4',
        ]);

        $this->actingAs($this->owner)->delete("/my/shop/{$product->id}")->assertRedirect();

        Storage::disk('public')->assertMissing(['offerings/gallery/a.jpg', 'offerings/videos/v.mp4']);
    }

    public function test_visitors_get_the_pictures_and_video_in_order(): void
    {
        $this->product([
            'image_path' => 'offerings/main.jpg',
            'gallery' => ['offerings/gallery/a.jpg'],
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $this->get($this->profile->publicUrl().'?tab=shop')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('offerings.0.media.0.type', 'image')
                ->where('offerings.0.media.1.type', 'image')
                ->where('offerings.0.media.2.type', 'embed')
                ->count('offerings.0.media', 3));
    }

    public function test_video_links_are_recognised(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoLinks::embed('https://www.youtube.com/shorts/dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoLinks::embed('youtube.com/watch?feature=share&v=dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/123', VideoLinks::embed('https://player.vimeo.com/video/123'));
        $this->assertNull(VideoLinks::embed('https://evil.test/youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(VideoLinks::embed(''));
    }
}
