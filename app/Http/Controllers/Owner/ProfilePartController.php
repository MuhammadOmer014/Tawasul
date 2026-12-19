<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileContact;
use App\Models\ProfileLink;
use App\Models\ProfileMedium;
use App\Support\PhoneCountries;
use App\Support\SocialLink;
use App\Support\SocialPlatforms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The repeating parts of a profile: links, contact details and media.
 *
 * Kept apart from ProfileController so the editor's own tabs stay small and
 * each part can be added or removed without saving the whole profile.
 */
class ProfilePartController extends Controller
{
    /**
     * Add a social link.
     */
    public function storeLink(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $validated = $request->validate([
            // Chosen from the list rather than typed: the key names the icon
            // the public page renders, so a free-text platform would show up
            // with no icon at all.
            'platform' => ['required', Rule::in(SocialPlatforms::keys())],
            // A custom link has no platform name to fall back on, so it has to
            // supply its own.
            'label' => [
                Rule::requiredIf($request->input('platform') === SocialPlatforms::CUSTOM),
                'nullable',
                'string',
                'max:60',
            ],
            // A username, a phone number or an address, by platform.
            'url' => ['required', 'string', 'max:2048'],
            'country' => ['nullable', Rule::in(PhoneCountries::isoCodes())],
        ]);

        $url = SocialLink::from($validated['platform'], $validated['url'], $validated['country'] ?? null);

        if ($url === null) {
            throw ValidationException::withMessages(['url' => SocialLink::error($validated['platform'])]);
        }

        $profile->links()->create([
            'platform' => $validated['platform'],
            'label' => $validated['label'] ?? null,
            'url' => $url,
            'position' => (int) $profile->links()->max('position') + 1,
        ]);

        return back()->with('status', __('Link added.'));
    }

    /**
     * Remove a social link.
     */
    public function destroyLink(Request $request, Profile $profile, ProfileLink $link): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);
        abort_unless($link->profile_id === $profile->id, 404);

        $link->delete();

        return back()->with('status', __('Link removed.'));
    }

    /**
     * Add a contact detail.
     */
    public function storeContact(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $validated = $request->validate([
            'type' => ['required', Rule::in(ProfileContact::TYPES)],
            'label' => ['nullable', 'string', 'max:60'],
            'value' => ['required', 'string', 'max:255'],
        ]);

        // An address holds line breaks; the rest do not.
        if ($validated['type'] !== 'address') {
            $validated['value'] = trim(str_replace(["\r", "\n"], ' ', $validated['value']));
        }

        if ($validated['type'] === 'email') {
            $request->validate(['value' => ['email']]);
        }

        if ($validated['type'] === 'phone') {
            $request->validate([
                'country' => ['nullable', Rule::in(PhoneCountries::isoCodes())],
            ]);
        }

        $profile->contacts()->create([
            ...$validated,
            'position' => (int) $profile->contacts()->max('position') + 1,
        ]);

        return back()->with('status', __('Contact detail added.'));
    }

    /**
     * Remove a contact detail.
     */
    public function destroyContact(Request $request, Profile $profile, ProfileContact $contact): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);
        abort_unless($contact->profile_id === $profile->id, 404);

        $contact->delete();

        return back()->with('status', __('Contact detail removed.'));
    }

    /**
     * Upload an image, video or file to the media tab.
     */
    public function storeMedium(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:image,video,file'],
            'category' => ['nullable', 'string', 'max:60'],
            // 50MB. Anything larger wants a direct-to-storage upload, which
            // needs S3 credentials this install does not have yet.
            'upload' => ['required', 'file', 'max:51200'],
        ]);

        $file = $request->file('upload');

        $profile->media()->create([
            'type' => $validated['type'],
            'title' => $validated['title'],
            'category' => $validated['category'] ?? null,
            'path' => $file->store('media', 'public'),
            'file_size' => $this->humanSize($file->getSize()),
            'extension' => mb_strtoupper($file->getClientOriginalExtension()),
            'position' => (int) $profile->media()->max('position') + 1,
        ]);

        return back()->with('status', __('Media uploaded.'));
    }

    /**
     * Remove a piece of media, and the file behind it.
     */
    public function destroyMedium(Request $request, Profile $profile, ProfileMedium $medium): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);
        abort_unless($medium->profile_id === $profile->id, 404);

        if ($medium->path !== null) {
            Storage::disk('public')->delete($medium->path);
        }

        $medium->delete();

        return back()->with('status', __('Media removed.'));
    }

    /**
     * Replace the whole week of opening hours.
     *
     * Saved as a week rather than a day at a time: the form shows all seven,
     * and a partial save would leave the card half describing itself.
     */
    public function updateHours(Request $request, Profile $profile): RedirectResponse
    {
        $this->authoriseOwner($request, $profile);

        $validated = $request->validate([
            'days' => ['required', 'array', 'size:7'],
            'days.*.day' => ['required', 'integer', 'between:0,6'],
            'days.*.is_closed' => ['boolean'],
            'days.*.opens_at' => ['nullable', 'date_format:H:i'],
            'days.*.closes_at' => ['nullable', 'date_format:H:i', 'after:days.*.opens_at'],
            // Empty follows the profile's country.
            'timezone' => ['nullable', 'string', Rule::in(\DateTimeZone::listIdentifiers())],
        ]);

        $profile->forceFill(['timezone' => $validated['timezone'] ?? null])->save();

        DB::transaction(function () use ($profile, $validated): void {
            foreach ($validated['days'] as $day) {
                $closed = (bool) ($day['is_closed'] ?? false);

                // A day with no times is closed whatever the box says, so the
                // two can never disagree on the public page.
                $open = $closed ? null : ($day['opens_at'] ?? null);
                $close = $closed ? null : ($day['closes_at'] ?? null);

                $profile->hours()->updateOrCreate(
                    ['day' => $day['day']],
                    [
                        'is_closed' => $closed || $open === null || $close === null,
                        'opens_at' => $open === null ? null : $open.':00',
                        'closes_at' => $close === null ? null : $close.':00',
                    ],
                );
            }
        });

        return back()->with('status', __('Opening hours saved.'));
    }

    /**
     * A byte count as something a person would say.
     */
    private function humanSize(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return round($bytes, 1).' '.$unit;
            }

            $bytes = (int) round($bytes / 1024);
        }

        return $bytes.' B';
    }

    /**
     * Refuse anything that is not the signed-in user's own profile.
     */
    private function authoriseOwner(Request $request, Profile $profile): void
    {
        abort_unless($profile->user_id === $request->user('web')->id, 403);
    }
}
