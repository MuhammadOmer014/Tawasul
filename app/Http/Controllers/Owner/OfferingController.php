<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileOffering;
use App\Support\Currencies;
use App\Support\VideoLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response as InertiaResponse;

/**
 * The products and services on the profile the owner is publishing as.
 *
 * Saving goes through POST, even for an edit, because a picture may come with
 * it and PHP only reads uploads from a POST body.
 */
class OfferingController extends Controller
{
    /**
     * Both lists, as the owner manages them.
     */
    public function index(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);
        $offerings = $profile->offerings()->get();

        return inertia('owner/shop/index', [
            'profileName' => $profile->name,
            'publicUrl' => $profile->publicUrl().'?tab=shop',
            'offerings' => $offerings->map(fn (ProfileOffering $offering): array => [
                'id' => $offering->id,
                'type' => $offering->type,
                'name' => $offering->name,
                'description' => $offering->description,
                'price' => $offering->price,
                'currency' => $offering->currency,
                'durationMinutes' => $offering->duration_minutes,
                'imageUrl' => $offering->imageUrl(),
                'gallery' => $offering->galleryImages(),
                'video' => $offering->video(),
                'videoUrl' => $offering->video_url,
                'isActive' => $offering->is_active,
            ])->all(),
            'currencies' => Currencies::CODES,
            // Whatever the owner last priced in, so a shop in one currency
            // does not have to pick it every time.
            'defaultCurrency' => $offerings->last()->currency ?? Currencies::DEFAULT,
        ]);
    }

    /**
     * Add a product or a service.
     */
    public function store(Request $request): RedirectResponse
    {
        $profile = $this->currentProfile($request);
        $validated = $this->validated($request);

        $offering = new ProfileOffering(['profile_id' => $profile->id]);
        $this->checkPictureCount($request, $offering);

        $offering->fill([
            ...$this->attributes($request, $validated, $validated['type']),
            ...$this->media($request, $offering),
            'type' => $validated['type'],
            'image_path' => $request->file('image')?->store('offerings', 'public'),
            'position' => (int) $profile->offerings()->max('position') + 1,
        ])->save();

        return back()->with('status', $validated['type'] === ProfileOffering::SERVICE
            ? __('Service added.')
            : __('Product added.'));
    }

    /**
     * Change one, including its picture.
     */
    public function update(Request $request, ProfileOffering $offering): RedirectResponse
    {
        $this->authorise($request, $offering);

        $validated = $this->validated($request, $offering->type);
        $this->checkPictureCount($request, $offering);
        $attributes = [
            ...$this->attributes($request, $validated, $offering->type),
            ...$this->media($request, $offering),
        ];

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($offering->image_path !== null) {
                Storage::disk('public')->delete($offering->image_path);
            }

            $attributes['image_path'] = $request->file('image')?->store('offerings', 'public');
        }

        $offering->update($attributes);

        return back()->with('status', __('Saved.'));
    }

    /**
     * Remove one. Orders and bookings made for it keep its name.
     */
    public function destroy(Request $request, ProfileOffering $offering): RedirectResponse
    {
        $this->authorise($request, $offering);

        Storage::disk('public')->delete($offering->storedFiles());

        $offering->delete();

        return back()->with('status', __('Deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?string $type = null): array
    {
        return $request->validate([
            'type' => [$type === null ? 'required' : 'prohibited', Rule::in(ProfileOffering::TYPES)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['required_with:price', 'nullable', Rule::in(Currencies::CODES)],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image' => ['boolean'],
            // More pictures, and which of the existing ones to drop.
            'images' => ['nullable', 'array', 'max:'.(ProfileOffering::MAX_PICTURES - 1)],
            'images.*' => ['image', 'max:5120'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['string'],
            // One video: uploaded, or a link to YouTube or Vimeo. 50MB, as for
            // the rest of the profile's media.
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:51200'],
            'video_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail): void {
                if (VideoLinks::embed((string) $value) === null) {
                    $fail(__('Paste a YouTube or Vimeo link.'));
                }
            }],
            'remove_video' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
    }

    /**
     * The columns the form sets, whichever way it was submitted.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(Request $request, array $validated, string $type): array
    {
        $hasPrice = ($validated['price'] ?? null) !== null;

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $hasPrice ? $validated['price'] : null,
            'currency' => $hasPrice ? $validated['currency'] : null,
            // How long it takes only means something for a service; a product
            // keeps none, whatever the form sent.
            'duration_minutes' => $type === ProfileOffering::SERVICE
                ? ($validated['duration_minutes'] ?? null)
                : null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * Refuse more pictures than one product may have, before anything is
     * stored.
     */
    private function checkPictureCount(Request $request, ProfileOffering $offering): void
    {
        $removing = array_intersect($request->input('remove_gallery', []), $offering->gallery ?? []);
        $kept = count($offering->gallery ?? []) - count($removing);
        $main = ($offering->image_path !== null && ! $request->boolean('remove_image')) || $request->hasFile('image');
        $total = (int) $main + $kept + count($request->file('images', []));

        if ($total > ProfileOffering::MAX_PICTURES) {
            throw ValidationException::withMessages([
                'images' => __('Up to :count pictures each.', ['count' => ProfileOffering::MAX_PICTURES]),
            ]);
        }
    }

    /**
     * The extra pictures and the video, after this save: dropped files are
     * deleted, new ones stored, and an upload or a link replaces whatever
     * video was there.
     *
     * @return array<string, mixed>
     */
    private function media(Request $request, ProfileOffering $offering): array
    {
        $disk = Storage::disk('public');

        // Only paths this product actually has can be removed.
        $removing = array_values(array_intersect($request->input('remove_gallery', []), $offering->gallery ?? []));
        $disk->delete($removing);

        $gallery = array_values(array_diff($offering->gallery ?? [], $removing));

        foreach ($request->file('images', []) as $file) {
            $gallery[] = $file->store('offerings/gallery', 'public');
        }

        $attributes = ['gallery' => $gallery === [] ? null : $gallery];

        $link = trim((string) $request->input('video_url', ''));
        $replacing = $request->hasFile('video') || $request->boolean('remove_video')
            || ($link !== '' && $link !== $offering->video_url);

        if ($replacing) {
            if ($offering->video_path !== null) {
                $disk->delete($offering->video_path);
            }

            $attributes['video_path'] = $request->file('video')?->store('offerings/videos', 'public');
            // An upload wins; otherwise a new link stays even if the old video
            // was removed in the same save.
            $attributes['video_url'] = ! $request->hasFile('video') && $link !== '' && $link !== $offering->video_url
                ? $link
                : null;
        } elseif ($link === '' && $request->has('video_url') && $offering->video_url !== null) {
            // The link was cleared.
            $attributes['video_url'] = null;
        }

        return $attributes;
    }

    private function currentProfile(Request $request): Profile
    {
        $user = $request->user('web');

        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();

        abort_if($profile === null, 404);

        return $profile;
    }

    private function authorise(Request $request, ProfileOffering $offering): void
    {
        abort_unless($offering->profile_id === $this->currentProfile($request)->id, 403);
    }
}
