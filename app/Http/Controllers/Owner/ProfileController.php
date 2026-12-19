<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ProfileAvatarRequest;
use App\Http\Requests\Owner\ProfileCoverRequest;
use App\Http\Requests\Owner\ProfileDetailsRequest;
use App\Http\Requests\Owner\ProfileRequest;
use App\Models\Profile;
use App\Models\ProfileHour;
use App\Support\AvatarCatalogue;
use App\Support\CoverCatalogue;
use App\Support\MapLinks;
use App\Support\PhoneCountries;
use App\Support\SocialPlatforms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Response as InertiaResponse;

/**
 * A card owner managing their own profiles.
 *
 * Every action is scoped to the signed-in user, so there is no way to reach
 * someone else's profile by guessing an id.
 */
class ProfileController extends Controller
{
    /**
     * Every profile the user owns.
     */
    public function index(Request $request): InertiaResponse
    {
        $user = $request->user('web');

        $profiles = $user->profiles()
            ->with('card:id,serial')
            ->withCount([
                'links', 'media', 'posts',
                // Rough on purpose: the cards are a glance, not a ledger, so
                // "upcoming" here is by the server clock.
                'appointments as upcoming_count' => fn ($query) => $query
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->where('scheduled_at', '>=', now()->startOfDay()),
                'inquiries as unread_count' => fn ($query) => $query->whereNull('read_at'),
            ])
            ->latest('id')
            ->get();

        return inertia('owner/profiles/index', [
            'profiles' => $profiles->map(fn (Profile $profile): array => [
                'id' => $profile->id,
                'name' => $profile->name,
                'title' => $profile->title,
                'type' => $profile->type,
                'isActive' => $profile->is_active,
                'isCurrent' => $profile->id === $user->current_profile_id,
                'serial' => $profile->card?->serial,
                'avatarUrl' => $profile->avatarUrl(),
                'linkCount' => $profile->links_count,
                'mediaCount' => $profile->media_count,
                'postCount' => $profile->posts_count,
                'upcomingCount' => $profile->upcoming_count,
                'unreadCount' => $profile->unread_count,
                // The one on the card opens at the owner's handle; every
                // other profile still has its own link.
                'publicUrl' => $profile->id === $user->current_profile_id
                    ? ($user->publicUrl() ?? $profile->publicUrl())
                    : $profile->publicUrl(),
            ])->all(),
        ]);
    }

    /**
     * The editor for one profile.
     */
    public function edit(Request $request, Profile $profile): InertiaResponse
    {
        $this->authoriseOwner($request, $profile);

        $profile->load(['links', 'contacts', 'media', 'hours']);

        return inertia('owner/profiles/edit', [
            'profile' => [
                'id' => $profile->id,
                'name' => $profile->name,
                'title' => $profile->title,
                'companyName' => $profile->company_name,
                'category' => $profile->category,
                'about' => $profile->about,
                'email' => $profile->email,
                'phoneCountry' => $profile->phone_country,
                'phoneNumber' => $profile->phone_number,
                'location' => $profile->location,
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'locale' => $profile->locale,
                'isAvailable' => $profile->is_available,
                'isActive' => $profile->is_active,
                'avatarUrl' => $profile->avatarUrl(),
                'avatar' => [
                    'uploadedUrl' => $profile->avatar_path === null
                        ? null
                        : Storage::disk('public')->url($profile->avatar_path),
                    'style' => $profile->avatar_style,
                    'seed' => $profile->avatar_seed,
                    'background' => $profile->avatar_background,
                ],
                'coverUrl' => $profile->cover_path === null
                    ? null
                    : Storage::disk('public')->url($profile->cover_path),
                'coverPreset' => $profile->cover_preset,
            ],
            'links' => $profile->links->map(fn ($link): array => [
                'id' => $link->id,
                'platform' => $link->platform,
                'label' => $link->displayLabel(),
                'url' => $link->url,
            ])->all(),
            'contacts' => $profile->contacts->map(fn ($contact): array => [
                'id' => $contact->id,
                'type' => $contact->type,
                'label' => $contact->label,
                'value' => $contact->value,
                // Shown as a link in the editor too, so the owner can check
                // the map opens somewhere real before a visitor tries it.
                'maps' => $contact->type === 'address'
                    ? MapLinks::for($contact->value)
                    : null,
            ])->all(),
            'media' => $profile->media->map(fn ($medium): array => [
                'id' => $medium->id,
                'type' => $medium->type,
                'title' => $medium->title,
                'category' => $medium->category,
                'source' => $medium->source(),
            ])->all(),
            // The sections already in use, offered back so the same one is
            // not spelt three different ways.
            'categories' => $profile->media
                ->pluck('category')
                ->filter()
                ->unique()
                ->values()
                ->all(),
            // Hours, booking slots and reminders all run on this clock.
            'timezone' => [
                'value' => $profile->timezone,
                'automatic' => Profile::zoneForCountry($profile->phone_country)
                    ?? (string) config('app.appointment_timezone'),
                'options' => \DateTimeZone::listIdentifiers(),
            ],
            'hours' => collect(ProfileHour::DAYS)
                ->map(function (string $name, int $day) use ($profile): array {
                    $hour = $profile->hours->firstWhere('day', $day);

                    return [
                        'day' => $day,
                        'name' => __($name),
                        // A day with no row at all counts as closed.
                        'isClosed' => $hour === null || $hour->is_closed,
                        'opensAt' => $hour === null ? null : mb_substr((string) $hour->opens_at, 0, 5),
                        'closesAt' => $hour === null ? null : mb_substr((string) $hour->closes_at, 0, 5),
                    ];
                })
                ->values()
                ->all(),
            'platforms' => SocialPlatforms::options(),
            'countries' => PhoneCountries::options(),
            // The same picker as onboarding.
            'avatarGallery' => AvatarCatalogue::gallery(),
            'avatarBackgrounds' => AvatarCatalogue::backgrounds(),
            'coverDesigns' => CoverCatalogue::designs(),
        ]);
    }

    /**
     * Add a profile to the user's own card.
     */
    public function store(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user('web');

        $profile = $user->profiles()->create([
            ...$request->validated(),
            'code' => Profile::generateCode(),
            // New profiles land on the same card the user already holds, if
            // they hold one at all.
            'card_id' => $user->cards()->value('id'),
        ]);

        return to_route('owner.profiles.edit', $profile)
            ->with('status', __('Profile created.'));
    }

    /**
     * Save the details tab.
     */
    public function update(ProfileDetailsRequest $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $profile->update($request->validated());

        return back()->with('status', __('Profile saved.'));
    }

    /**
     * Replace the profile or cover picture.
     */
    public function updateImage(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $validated = $request->validate([
            'kind' => ['required', 'in:avatar,cover'],
            'image' => ['required', 'image', 'max:5120'],
        ]);

        $column = $validated['kind'] === 'avatar' ? 'avatar_path' : 'cover_path';

        // The old file goes as soon as the new one is stored, so an abandoned
        // upload does not sit on the disk forever.
        $previous = $profile->{$column};

        $path = $request->file('image')->store('profiles', 'public');

        $profile->forceFill([$column => $path])->save();

        if ($previous !== null) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('status', __('Image updated.'));
    }

    /**
     * Change the profile picture: a photo, a drawn avatar, or neither, and
     * the colour behind it.
     */
    public function updateAvatar(ProfileAvatarRequest $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $data = $request->validated();
        $previous = $profile->avatar_path;

        $profile->avatar_background = $data['avatar_background'] ?? null;

        // A photo and a drawn avatar are alternatives, so choosing one clears
        // the other.
        match ($data['source']) {
            'upload' => $profile->forceFill([
                'avatar_path' => $request->file('avatar')?->store('profiles/avatars', 'public'),
                'avatar_style' => null,
                'avatar_seed' => null,
            ]),
            'gallery' => $profile->forceFill([
                'avatar_path' => null,
                'avatar_style' => $data['avatar_style'],
                'avatar_seed' => $data['avatar_seed'],
            ]),
            'none' => $profile->forceFill([
                'avatar_path' => null,
                'avatar_style' => null,
                'avatar_seed' => null,
            ]),
            default => $profile,
        };

        $profile->save();

        // The old photo goes once nothing points at it any more.
        if ($previous !== null && $previous !== $profile->avatar_path) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('status', __('Picture saved.'));
    }

    /**
     * Change the cover: an uploaded photo, a ready-made design, or none.
     */
    public function updateCover(ProfileCoverRequest $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $data = $request->validated();
        $previous = $profile->cover_path;

        // A photo and a design are alternatives, so choosing one clears the
        // other.
        $profile->forceFill(match ($data['source']) {
            'upload' => [
                'cover_path' => $request->file('cover')?->store('profiles/covers', 'public'),
                'cover_preset' => null,
            ],
            'preset' => ['cover_path' => null, 'cover_preset' => $data['cover_preset']],
            default => ['cover_path' => null, 'cover_preset' => null],
        })->save();

        if ($previous !== null && $previous !== $profile->cover_path) {
            Storage::disk('public')->delete($previous);
        }

        return back()->with('status', __('Cover saved.'));
    }

    /**
     * Make this the profile a card tap opens.
     */
    public function makeCurrent(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $request->user('web')->forceFill(['current_profile_id' => $profile->id])->save();

        return back()->with('status', __(':name is now the profile your card opens.', [
            'name' => $profile->name,
        ]));
    }

    /**
     * Delete a profile.
     */
    public function destroy(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $user = $request->user('web');

        if ($user->profiles()->count() === 1) {
            return back()->with('error', __('You cannot delete your only profile.'));
        }

        // The card has to keep opening something, so hand it the next one
        // before the current profile goes.
        if ($user->current_profile_id === $profile->id) {
            $user->forceFill([
                'current_profile_id' => $user->profiles()->whereKeyNot($profile->id)->value('id'),
            ])->save();
        }

        $profile->delete();

        return to_route('owner.profiles.index')->with('status', __('Profile deleted.'));
    }

    /**
     * Refuse anything that is not the signed-in user's own profile.
     */
    private function authoriseOwner(Request $request, Profile $profile): void
    {
        abort_unless($profile->user_id === $request->user('web')->id, 403);
    }
}
