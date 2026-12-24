<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProfileResource;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * A card owner's own profiles. Every action is scoped to the token's user, so
 * an id from another account is a 403, never someone else's data.
 */
class ProfileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => ProfileResource::collection(self::withStats($request)->get()),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'in:personal,business'],
            'make_current' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => $data['type'] ?? 'personal',
            'name' => $data['name'],
            'title' => $data['title'] ?? null,
            'location' => $data['city'] ?? null,
            // New profiles land on the card the user already holds, if any.
            'card_id' => $user->cards()->value('id'),
        ]);

        if ($user->current_profile_id === null || ($data['make_current'] ?? false)) {
            $user->forceFill(['current_profile_id' => $profile->id])->save();
        }

        return $this->respond($request, $profile, 201);
    }

    public function update(Request $request, Profile $profile): JsonResponse
    {
        $this->authoriseOwner($request, $profile);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
        ]);

        $changes = [];

        foreach (['name' => 'name', 'title' => 'title', 'city' => 'location'] as $input => $column) {
            if (array_key_exists($input, $data)) {
                $changes[$column] = $data[$input];
            }
        }

        $profile->update($changes);

        return $this->respond($request, $profile);
    }

    public function destroy(Request $request, Profile $profile): JsonResponse
    {
        $this->authoriseOwner($request, $profile);

        $user = $request->user();

        if ($user->profiles()->count() === 1) {
            throw ValidationException::withMessages(['profile' => [__('You cannot delete your only profile.')]]);
        }

        // The card has to keep opening something, so hand it the next one
        // before the current profile goes.
        if ($user->current_profile_id === $profile->id) {
            $user->forceFill([
                'current_profile_id' => $user->profiles()->whereKeyNot($profile->id)->value('id'),
            ])->save();
        }

        $profile->delete();

        return response()->json(['message' => __('Profile deleted.')]);
    }

    public function makeCurrent(Request $request, Profile $profile): JsonResponse
    {
        $this->authoriseOwner($request, $profile);

        $request->user()->forceFill(['current_profile_id' => $profile->id])->save();

        return $this->respond($request, $profile);
    }

    /**
     * The user's profiles with the counts the app shows on each card.
     */
    public static function withStats(Request $request)
    {
        return $request->user()->profiles()
            ->withCount([
                'posts',
                'appointments as upcoming_count' => fn ($query) => $query
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->where('scheduled_at', '>=', now()->startOfDay()),
                'inquiries as unread_count' => fn ($query) => $query->whereNull('read_at'),
            ])
            ->oldest('id');
    }

    private function respond(Request $request, Profile $profile, int $status = 200): JsonResponse
    {
        $fresh = self::withStats($request)->findOrFail($profile->id);

        return response()->json(['data' => new ProfileResource($fresh)], $status);
    }

    private function authoriseOwner(Request $request, Profile $profile): void
    {
        abort_unless($profile->user_id === $request->user()->id, 403);
    }
}
