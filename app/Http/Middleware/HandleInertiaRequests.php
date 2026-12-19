<?php

namespace App\Http\Middleware;

use App\Enums\CardStatus;
use App\Models\Appointment;
use App\Models\Card;
use App\Models\ProfileInquiry;
use App\Models\ProfileOrder;
use App\Models\ProfileReview;
use App\Support\Locales;
use App\Support\SocialProviders;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'visitor' => fn () => $this->visitor($request),
            'socialProviders' => fn () => SocialProviders::all(),
            'i18n' => fn () => [
                'locale' => app()->getLocale(),
                'siteDefault' => Locales::siteDefault(),
                // What this person chose themselves; null follows the default.
                'preference' => $request->user('web')?->interface_locale,
                'available' => Locales::options(),
            ],
            'flash' => [
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                // For visitors on a public profile, kept apart from 'error'.
                'visitorError' => fn () => $request->session()->get('visitorError'),
            ],
            'navCounts' => fn () => $this->navCounts($request),
            // The team this person runs, if any: opens the Company section.
            'managedCompany' => fn () => ($company = $request->user('web')?->managedCompany()) === null
                ? null
                : ['name' => $company->name],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The numbers beside sidebar links: what is waiting for this person.
     *
     * @return array<string, int>|null
     */
    private function navCounts(Request $request): ?array
    {
        $user = $request->user('web');

        if ($user === null) {
            return null;
        }

        $profileIds = $user->profiles()->pluck('id');

        $counts = [
            'inquiries' => ProfileInquiry::whereIn('profile_id', $profileIds)->whereNull('read_at')->count(),
            // What is waiting on the owner: bookings to confirm, orders to
            // answer.
            'appointments' => Appointment::whereIn('profile_id', $profileIds)
                ->where('status', 'pending')
                ->where('scheduled_at', '>=', now())
                ->count(),
            'orders' => ProfileOrder::whereIn('profile_id', $profileIds)->where('status', 'new')->count(),
            'reviews' => ProfileReview::whereIn('profile_id', $profileIds)->where('is_published', false)->count(),
        ];

        if ($user->isSuperAdmin()) {
            $counts['pendingCards'] = Card::ofStatus(CardStatus::Pending)->count();
        }

        return $counts;
    }

    /**
     * The signed-in visitor, if there is one.
     *
     * @return array{name: string, avatarUrl: string|null}|null
     */
    private function visitor(Request $request): ?array
    {
        $visitor = $request->user('visitor');

        return $visitor === null ? null : [
            'name' => $visitor->name,
            'avatarUrl' => $visitor->avatar_url,
        ];
    }
}
