<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PagePost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response as InertiaResponse;

/**
 * Everything on a page beyond its name: the header, the contact buttons and
 * the posts.
 *
 * The name, description, contact details and published switch are saved by
 * CommunityController::updatePage; this controller owns the editor screen,
 * the pictures and the posts.
 */
class PageContentController extends Controller
{
    /**
     * The editor for one page.
     */
    public function edit(Request $request, Page $page): InertiaResponse
    {
        $this->authorisePage($request, $page);

        $page->loadCount('members');

        return inertia('owner/community/page-edit', [
            'page' => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'description' => $page->description,
                'category' => $page->category,
                'isPublished' => $page->is_published,
                'memberCount' => $page->members_count,
                'publicUrl' => url("/p/{$page->slug}"),
                'logoUrl' => $page->logoUrl(),
                'coverUrl' => $page->coverUrl(),
                'phone' => $page->phone,
                'whatsapp' => $page->whatsapp,
                'email' => $page->email,
                'website' => $page->website,
                'address' => $page->address,
            ],
            'posts' => $page->posts()->get()->map(fn (PagePost $post): array => [
                'id' => $post->id,
                'body' => $post->body,
                'imageUrl' => $post->imageUrl(),
                'date' => $post->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    /**
     * Replace or remove the logo and the cover.
     */
    public function updateImages(Request $request, Page $page): RedirectResponse
    {
        $this->authorisePage($request, $page);

        $request->validate([
            'logo' => ['nullable', 'image', 'max:5120'],
            'cover' => ['nullable', 'image', 'max:8192'],
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
        ]);

        foreach (['logo' => 'pages/logos', 'cover' => 'pages/covers'] as $field => $folder) {
            $column = $field.'_path';
            $file = $request->file($field);

            if ($file === null && ! $request->boolean('remove_'.$field)) {
                continue;
            }

            if ($page->{$column} !== null) {
                Storage::disk('public')->delete($page->{$column});
            }

            $stored = $file?->store($folder, 'public');

            abort_if($stored === false, 500, __('The picture could not be saved.'));

            $page->{$column} = $stored;
        }

        $page->save();

        return back()->with('status', __('Header saved.'));
    }

    /**
     * Publish a post on the page.
     */
    public function storePost(Request $request, Page $page): RedirectResponse
    {
        $this->authorisePage($request, $page);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $page->posts()->create([
            'body' => $validated['body'],
            'image_path' => $request->file('image')?->store('pages/posts', 'public'),
        ]);

        return back()->with('status', __('Post published.'));
    }

    /**
     * Delete a post, and its picture.
     */
    public function destroyPost(Request $request, Page $page, PagePost $post): RedirectResponse
    {
        $this->authorisePage($request, $page);

        abort_unless($post->page_id === $page->id, 404);

        if ($post->image_path !== null) {
            Storage::disk('public')->delete($post->image_path);
        }

        $post->delete();

        return back()->with('status', __('Post deleted.'));
    }

    private function authorisePage(Request $request, Page $page): void
    {
        abort_unless($page->user_id === $request->user('web')->id, 403);
    }
}
