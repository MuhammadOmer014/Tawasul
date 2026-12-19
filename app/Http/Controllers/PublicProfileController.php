<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicProfile\CommentRequest;
use App\Http\Requests\PublicProfile\InquiryRequest;
use App\Http\Requests\PublicProfile\ReviewRequest;
use App\Models\Profile;
use App\Models\ProfileContact;
use App\Models\ProfileMedium;
use App\Models\ProfileOffering;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfilePostLike;
use App\Models\ProfilePostSave;
use App\Models\ProfileProject;
use App\Models\ProfileReview;
use App\Models\ProfileStory;
use App\Support\ConnectorDelivery;
use App\Support\MapLinks;
use App\Support\PhoneCountries;
use App\Support\PublicProfiles;
use App\Support\StoryViewers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class PublicProfileController extends Controller
{
    /**
     * Show the page a visitor lands on after tapping a card.
     *
     * Every action here takes the handle or code from the URL as its first
     * argument only because the router passes it: the profile is resolved from
     * the route itself, which knows which of the two it was.
     */
    public function show(Request $request, string $key): InertiaResponse
    {
        $profile = $this->resolve($request);

        // Which posts this visitor has already reacted to, fetched once rather
        // than per post.
        $visitor = $request->user('visitor');

        $liked = $visitor === null ? [] : ProfilePostLike::whereIn(
            'profile_post_id', $profile->posts->pluck('id')
        )->where('visitor_id', $visitor->id)->pluck('profile_post_id')->all();

        $saved = $visitor === null ? [] : ProfilePostSave::whereIn(
            'profile_post_id', $profile->posts->pluck('id')
        )->where('visitor_id', $visitor->id)->pluck('profile_post_id')->all();

        // Stories this viewer has watched lose their ring in the strip.
        $seen = StoryViewers::seen($request, $profile->stories->pluck('id')->all());

        // The owner looking at their own page can open who watched each story
        // from the player; everyone else sees only the count.
        $isOwner = $request->user()?->getKey() === $profile->user_id;

        if ($isOwner) {
            $profile->stories->load(StoryViewers::eagerLoad());
        } else {
            $profile->stories->loadSum('views', 'views');
        }

        return inertia('public/profile', [
            'profile' => [
                'name' => $profile->name,
                'username' => $profile->user->username,
                'key' => PublicProfiles::key($request, $profile),
                'title' => $profile->title,
                'category' => $profile->category,
                // A team member's card always carries the company's current
                // name and logo.
                'companyName' => $profile->company->name ?? $profile->company_name,
                'companyLogoUrl' => $profile->company?->logoUrl(),
                'about' => $profile->about,
                'location' => $profile->location,
                'maps' => MapLinks::for($profile->location),
                'directions' => MapLinks::directions($profile->location, $profile->latitude, $profile->longitude),
                'isAvailable' => $profile->is_available,
                'avatarUrl' => $profile->avatarUrl(),
                'avatarBackground' => $profile->avatar_background,
                'email' => $profile->email,
                'phone' => $this->phone($profile),
                'vcardUrl' => PublicProfiles::url($request, 'vcard', $profile),
            ],
            'contacts' => $profile->contacts->map(fn (ProfileContact $contact): array => [
                'id' => $contact->id,
                'type' => $contact->type,
                'label' => $contact->label,
                'value' => $contact->value,
                // Only an address has anywhere to open.
                'maps' => $contact->type === 'address'
                    ? MapLinks::for($contact->value)
                    : null,
            ])->all(),
            'links' => $profile->links->map(fn ($link): array => [
                'platform' => $link->platform,
                'label' => $link->displayLabel(),
                'url' => $link->url,
            ])->all(),
            'hours' => $profile->hours->map(fn ($hour): array => [
                'day' => $hour->dayName(),
                'summary' => $hour->summary(),
                'isClosed' => $hour->is_closed,
            ])->all(),
            'projects' => $profile->projects->map(fn (ProfileProject $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'description' => $project->description,
                'url' => $project->url,
                'colour' => $project->colour,
                'icon' => $project->icon,
                'initial' => $project->initial(),
            ])->all(),
            'media' => $profile->media->map(fn (ProfileMedium $medium): array => [
                'id' => $medium->id,
                'type' => $medium->type,
                'title' => $medium->title,
                'source' => $medium->source(),
                'duration' => $medium->duration,
                'fileSize' => $medium->file_size,
                'extension' => $medium->extension,
            ])->all(),
            'stories' => $profile->stories->map(fn (ProfileStory $story): array => [
                'id' => $story->id,
                'author' => $story->author_name,
                'shortName' => $story->shortName(),
                'caption' => $story->caption,
                'imageUrl' => $story->imageUrl(),
                'seen' => in_array($story->id, $seen, true),
                'views' => $isOwner
                    ? (int) $story->views->sum('views')
                    : (int) $story->views_sum_views,
                'audience' => $isOwner ? StoryViewers::audience($story) : null,
            ])->all(),
            'posts' => $profile->posts->map(fn (ProfilePost $post): array => [
                'id' => $post->id,
                'caption' => $post->caption,
                'imageUrl' => $post->imageUrl(),
                'likes' => $post->likes_count,
                'isLiked' => in_array($post->id, $liked, true),
                'isSaved' => in_array($post->id, $saved, true),
                'date' => $post->created_at?->diffForHumans(),
                'comments' => $post->comments->map(fn ($comment): array => [
                    'id' => $comment->id,
                    'author' => $comment->author_name,
                    'body' => $comment->body,
                    'date' => $comment->created_at?->diffForHumans(),
                ])->all(),
            ])->all(),
            'reviews' => $this->reviews($profile),
            'offerings' => $profile->offerings()->active()->get()
                ->map(fn (ProfileOffering $offering): array => [
                    'id' => $offering->id,
                    'type' => $offering->type,
                    'name' => $offering->name,
                    'description' => $offering->description,
                    'price' => $offering->price,
                    'currency' => $offering->currency,
                    'durationMinutes' => $offering->duration_minutes,
                    'imageUrl' => $offering->imageUrl(),
                    // Every picture, then the video, to swipe through.
                    'media' => $offering->media(),
                ])->all(),
            // For the order form's dialling-code picker.
            'countries' => PhoneCountries::options(),
            'ordered' => $request->session()->get('ordered'),
        ]);
    }

    /**
     * Record a message a visitor sent from the enquiry tab.
     */
    public function inquire(InquiryRequest $request, string $key): RedirectResponse
    {
        $profile = $this->resolve($request);

        $inquiry = $profile->inquiries()->create($request->validated());

        ConnectorDelivery::notify($profile, 'inquiry.received', [
            'name' => $inquiry->name,
            'email' => $inquiry->email,
            'phone' => $inquiry->phone,
            'message' => $inquiry->message,
        ]);

        return back()->with('status', __('Thanks — your message has been sent.'));
    }

    /**
     * Record a comment a visitor left on a post.
     */
    public function comment(CommentRequest $request, string $key, ProfilePost $post): RedirectResponse
    {
        $profile = $this->resolve($request);

        abort_unless($post->profile_id === $profile->id, 404);

        // Written through the model rather than the relation, whose published
        // constraint is for reading the feed.
        //
        // Comments show straight away, unlike reviews: a review moves the
        // aggregate score, a comment is just text under a post. The column
        // stays so the owner can hide one from the dashboard.
        $visitor = $request->user('visitor');

        ProfilePostComment::create([
            ...$request->validated(),
            'profile_post_id' => $post->id,
            'visitor_id' => $visitor->id,
            // The name comes from the signed-in account, never the payload.
            'author_name' => $visitor->name,
            'is_published' => true,
        ]);

        return back()->with('status', __('Comment posted.'));
    }

    /**
     * Record a rating a visitor left.
     */
    public function review(ReviewRequest $request, string $key): RedirectResponse
    {
        $profile = $this->resolve($request);

        // Held back until the owner publishes it, so the page cannot be
        // defaced by whoever taps the card.
        $review = $profile->reviews()->create([
            ...$request->validated(),
            'is_published' => false,
        ]);

        ConnectorDelivery::notify($profile, 'review.submitted', [
            'author' => $review->author_name,
            'rating' => $review->rating,
            'comment' => $review->comment,
        ]);

        return back()->with('status', __('Thanks — your review will appear once it is approved.'));
    }

    /**
     * The published reviews, with the summary the tab renders.
     *
     * @return array{average: float, total: int, distribution: array<int, int>, items: array<int, array<string, mixed>>}
     */
    private function reviews(Profile $profile): array
    {
        $reviews = $profile->reviews()->published()->get();

        return [
            'average' => round((float) $reviews->avg('rating'), 1),
            'total' => $reviews->count(),
            'distribution' => collect(range(5, 1))
                ->mapWithKeys(fn (int $stars): array => [
                    $stars => $reviews->where('rating', $stars)->count(),
                ])
                ->all(),
            'items' => $reviews->map(fn (ProfileReview $review): array => [
                'id' => $review->id,
                'author' => $review->author_name,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'date' => $review->created_at?->diffForHumans(),
            ])->all(),
        ];
    }

    /**
     * Download the profile as a contact card.
     */
    public function vcard(Request $request, string $key): SymfonyResponse
    {
        $profile = $this->resolve($request);

        $lines = array_filter([
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.$this->escape($profile->name),
            'FN:'.$this->escape($profile->name),
            $profile->company_name === null ? null : 'ORG:'.$this->escape($profile->company_name),
            $profile->title === null ? null : 'TITLE:'.$this->escape($profile->title),
            $profile->email === null ? null : 'EMAIL;TYPE=INTERNET:'.$this->escape($profile->email),
            $this->phone($profile) === null ? null : 'TEL;TYPE=CELL:'.$this->escape($this->phone($profile)),
            $profile->location === null ? null : 'ADR;TYPE=WORK:;;'.$this->escape($profile->location),
            'URL:'.PublicProfiles::url($request, 'show', $profile),
            $profile->about === null ? null : 'NOTE:'.$this->escape($profile->about),
            'END:VCARD',
        ]);

        return new Response(implode("\r\n", $lines), 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.($profile->user->username ?? $profile->code).'.vcf"',
        ]);
    }

    /**
     * The live profile behind the handle or code, with everything the page renders.
     */
    /**
     * The way to the owner: a map with the visitor's route, travel times and
     * a hand-off to their own maps app. The route itself is worked out in the
     * browser, from the visitor's location, which never reaches this server.
     */
    public function directions(Request $request, string $key): InertiaResponse
    {
        $profile = PublicProfiles::resolve($request, ['user']);
        $links = MapLinks::directions($profile->location, $profile->latitude, $profile->longitude);

        abort_if($links === null, 404);

        return inertia('public/directions', [
            'profile' => [
                'name' => $profile->name,
                'title' => $profile->title,
                'key' => PublicProfiles::key($request, $profile),
                'avatarUrl' => $profile->avatarUrl(),
                'avatarBackground' => $profile->avatar_background,
                'vcardUrl' => PublicProfiles::url($request, 'vcard', $profile),
            ],
            'destination' => [
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                // Without a pin the browser looks the address up instead.
                'address' => $profile->location,
                'pinned' => $links['pinned'],
            ],
            'links' => [
                'google' => $links['google'],
                'apple' => $links['apple'],
            ],
            'shareUrl' => PublicProfiles::url($request, 'directions', $profile),
        ]);
    }

    private function resolve(Request $request): Profile
    {
        return PublicProfiles::resolve($request, [
            'links', 'contacts', 'hours', 'projects', 'media', 'stories',
            'posts.comments', 'user', 'company',
        ]);
    }

    /**
     * The dialling code and number as one displayable string.
     */
    private function phone(Profile $profile): ?string
    {
        if ($profile->phone_number === null) {
            return null;
        }

        $dial = PhoneCountries::dialFor($profile->phone_country);

        return trim(($dial ?? '').' '.$profile->phone_number);
    }

    /**
     * Escape the characters vCard treats as structure.
     */
    private function escape(string $value): string
    {
        return str_replace(
            ['\\', "\r\n", "\n", ',', ';'],
            ['\\\\', '\\n', '\\n', '\\,', '\\;'],
            $value,
        );
    }
}
