<?php

namespace Tests\Feature\Owner;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PageContentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->owner->completeOnboarding();

        $this->page = $this->owner->pages()->create([
            'name' => 'Café Layla',
            'slug' => 'cafe-layla',
            'is_published' => true,
        ]);
    }

    public function test_creating_a_page_opens_its_editor(): void
    {
        $this->actingAs($this->owner)
            ->post('/my/pages', ['name' => 'Studio Nour'])
            ->assertRedirect('/my/pages/'.Page::where('slug', 'studio-nour')->value('id'));

        $this->actingAs($this->owner)
            ->get('/my/pages/'.$this->page->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('owner/community/page-edit')
                ->where('page.name', 'Café Layla')
                ->has('posts', 0));
    }

    public function test_the_header_pictures_are_stored_and_replaced(): void
    {
        $this->actingAs($this->owner)->post("/my/pages/{$this->page->id}/images", [
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            'cover' => UploadedFile::fake()->image('cover.jpg', 1500, 500),
        ])->assertSessionHasNoErrors();

        $first = $this->page->refresh()->logo_path;
        Storage::disk('public')->assertExists([$first, $this->page->cover_path]);

        $this->actingAs($this->owner)->post("/my/pages/{$this->page->id}/images", [
            'logo' => UploadedFile::fake()->image('new.png', 200, 200),
            'remove_cover' => '1',
        ]);

        $this->page->refresh();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($this->page->logo_path);
        $this->assertNull($this->page->cover_path);
    }

    public function test_contact_details_become_buttons_on_the_public_page(): void
    {
        $this->actingAs($this->owner)->patch("/my/pages/{$this->page->id}", [
            'name' => 'Café Layla',
            'is_published' => '1',
            'phone' => '+971 50 123 4567',
            'whatsapp' => '+971 50 123 4567',
            'email' => 'hello@cafe.test',
            'website' => 'cafe.test',
            'address' => 'Jumeirah Beach Road, Dubai',
        ])->assertSessionHasNoErrors();

        // A bare domain is taken to mean https.
        $this->assertSame('https://cafe.test', $this->page->refresh()->website);

        auth('web')->logout();

        $this->get('/p/cafe-layla')->assertInertia(fn (Assert $page) => $page
            ->component('public/page')
            ->where('page.contacts.0', ['type' => 'phone', 'value' => '+971 50 123 4567', 'href' => 'tel:+971501234567'])
            ->where('page.contacts.1.href', 'https://wa.me/971501234567')
            ->where('page.contacts.2.href', 'mailto:hello@cafe.test')
            ->where('page.contacts.3.value', 'cafe.test')
            ->where('page.contacts.4.type', 'address')
            ->where('isOwner', false));
    }

    public function test_a_bad_phone_number_is_refused(): void
    {
        $this->actingAs($this->owner)
            ->patch("/my/pages/{$this->page->id}", ['name' => 'Café Layla', 'phone' => 'call me'])
            ->assertSessionHasErrors('phone');
    }

    public function test_posts_are_published_and_shown_newest_first(): void
    {
        $this->actingAs($this->owner)->post("/my/pages/{$this->page->id}/posts", ['body' => 'We are open!']);
        $this->actingAs($this->owner)->post("/my/pages/{$this->page->id}/posts", [
            'body' => 'New cake on the menu',
            'image' => UploadedFile::fake()->image('cake.jpg'),
        ]);

        $this->get('/p/cafe-layla')->assertInertia(fn (Assert $page) => $page
            ->has('posts', 2)
            ->where('posts.0.body', 'New cake on the menu')
            ->where('posts.0.imageUrl', fn ($url) => $url !== null)
            ->where('posts.1.body', 'We are open!'));

        $post = $this->page->posts()->first();

        $this->actingAs($this->owner)->delete("/my/pages/{$this->page->id}/posts/{$post->id}");

        Storage::disk('public')->assertMissing($post->image_path);
        $this->assertSame(1, $this->page->posts()->count());
    }

    public function test_the_owner_sees_an_edit_link_instead_of_follow(): void
    {
        $this->actingAs($this->owner)->get('/p/cafe-layla')->assertInertia(fn (Assert $page) => $page
            ->where('isOwner', true)
            ->where('editUrl', route('owner.pages.edit', $this->page)));
    }

    public function test_someone_else_cannot_touch_the_page(): void
    {
        $other = User::factory()->create();
        $other->completeOnboarding();

        $post = $this->page->posts()->create(['body' => 'Hi']);

        $this->actingAs($other)->get("/my/pages/{$this->page->id}")->assertForbidden();
        $this->actingAs($other)->post("/my/pages/{$this->page->id}/posts", ['body' => 'Spam'])->assertForbidden();
        $this->actingAs($other)->post("/my/pages/{$this->page->id}/images", [])->assertForbidden();
        $this->actingAs($other)->delete("/my/pages/{$this->page->id}/posts/{$post->id}")->assertForbidden();
    }
}
