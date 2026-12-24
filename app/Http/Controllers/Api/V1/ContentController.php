<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileContact;
use App\Models\ProfilePost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Posts and contact details on the user's current card.
 */
class ContentController extends Controller
{
    public function posts(Request $request): JsonResponse
    {
        $posts = $this->profile($request)->posts()->latest()->limit(50)->get();

        return response()->json(['data' => $posts->map(fn (ProfilePost $p) => $this->post($p))]);
    }

    public function storePost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'caption' => ['required', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);

        $post = $this->profile($request)->posts()->create([
            'caption' => $data['caption'],
            'path' => $request->file('image')?->store('posts', 'public'),
        ]);

        return response()->json(['data' => $this->post($post)], 201);
    }

    public function destroyPost(Request $request, ProfilePost $post): JsonResponse
    {
        abort_unless($request->user()->profiles()->whereKey($post->profile_id)->exists(), 403);

        if ($post->path !== null) {
            Storage::disk('public')->delete($post->path);
        }
        $post->delete();

        return response()->json(['message' => 'Post deleted.']);
    }

    public function contacts(Request $request): JsonResponse
    {
        $rows = $this->profile($request)->contacts()->orderBy('position')->get();

        return response()->json(['data' => $rows->map(fn (ProfileContact $c) => $this->contact($c))]);
    }

    public function storeContact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(ProfileContact::TYPES)],
            'label' => ['nullable', 'string', 'max:60'],
            'value' => ['required', 'string', 'max:255'],
        ]);

        $profile = $this->profile($request);
        $contact = $profile->contacts()->create($data + ['position' => (int) $profile->contacts()->max('position') + 1]);

        return response()->json(['data' => $this->contact($contact)], 201);
    }

    public function destroyContact(Request $request, ProfileContact $contact): JsonResponse
    {
        abort_unless($request->user()->profiles()->whereKey($contact->profile_id)->exists(), 403);
        $contact->delete();

        return response()->json(['message' => 'Contact removed.']);
    }

    private function profile(Request $request): Profile
    {
        $user = $request->user();
        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();
        abort_if($profile === null, 404);

        return $profile;
    }

    private function post(ProfilePost $p): array
    {
        return [
            'id' => $p->id,
            'caption' => $p->caption,
            'imageUrl' => $p->imageUrl(),
            'likes' => (int) $p->likes_count,
            'createdAt' => $p->created_at?->toIso8601String(),
        ];
    }

    private function contact(ProfileContact $c): array
    {
        return ['id' => $c->id, 'type' => $c->type, 'label' => $c->label, 'value' => $c->value];
    }
}
