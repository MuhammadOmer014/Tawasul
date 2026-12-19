<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CardStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Card;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileInquiry;
use App\Models\ProfilePost;
use App\Models\ProfileReview;
use App\Models\User;
use Carbon\CarbonInterface;
use Inertia\Response as InertiaResponse;

/**
 * The platform at a glance: how much there is, how it is moving, and what
 * happened most recently.
 */
class DashboardController extends Controller
{
    /**
     * How many days the signup trend covers.
     */
    private const TREND_DAYS = 30;

    public function __invoke(): InertiaResponse
    {
        $since = now()->subDays(self::TREND_DAYS - 1)->startOfDay();
        $lastPeriod = now()->subDays(self::TREND_DAYS * 2 - 1)->startOfDay();

        $usersThisPeriod = User::where('created_at', '>=', $since)->count();
        $usersLastPeriod = User::whereBetween('created_at', [$lastPeriod, $since])->count();

        return inertia('admin/dashboard', [
            'stats' => [
                'users' => [
                    'total' => User::count(),
                    'recent' => $usersThisPeriod,
                    'change' => $this->change($usersThisPeriod, $usersLastPeriod),
                    'blocked' => User::whereNotNull('blocked_at')->count(),
                ],
                'cards' => [
                    'total' => Card::count(),
                    'pending' => Card::ofStatus(CardStatus::Pending)->count(),
                    'active' => Card::ofStatus(CardStatus::Active)->count(),
                    'blocked' => Card::ofStatus(CardStatus::Blocked)->count(),
                ],
                'profiles' => [
                    'total' => Profile::count(),
                    'live' => Profile::where('is_active', true)->count(),
                ],
                'companies' => [
                    'total' => Company::count(),
                    'admins' => User::where('role', UserRole::CompanyAdmin)->count(),
                ],
                'engagement' => [
                    'appointments' => Appointment::count(),
                    'inquiries' => ProfileInquiry::count(),
                    'reviews' => ProfileReview::count(),
                    'posts' => ProfilePost::count(),
                    'averageRating' => round((float) ProfileReview::avg('rating'), 1),
                ],
            ],
            'signups' => $this->signups($since),
            'recentUsers' => User::query()
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roleLabel' => $user->role->label(),
                    'isBlocked' => $user->isBlocked(),
                    'joined' => $user->created_at?->diffForHumans(),
                ])->all(),
            'recentCards' => Card::query()
                ->with('user:id,name')
                ->latest('id')
                ->limit(6)
                ->get()
                ->map(fn (Card $card): array => [
                    'id' => $card->id,
                    'serial' => $card->serial,
                    'status' => $card->status()->value,
                    'statusLabel' => $card->status()->label(),
                    'recipient' => $card->user_id !== null ? $card->user->name : ($card->issued_to_name ?? $card->issued_to_email),
                    'created' => $card->created_at?->diffForHumans(),
                ])->all(),
        ]);
    }

    /**
     * New accounts per day, with empty days filled in so the chart has no gaps.
     *
     * @return array<int, array{date: string, label: string, count: int}>
     */
    private function signups(CarbonInterface $since): array
    {
        $counts = User::query()
            ->where('created_at', '>=', $since)
            ->get(['created_at'])
            ->countBy(fn (User $user): string => $user->created_at->toDateString());

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(function (int $offset) use ($since, $counts): array {
                $day = $since->copy()->addDays($offset);

                return [
                    'date' => $day->toDateString(),
                    'label' => $day->translatedFormat(__('M j')),
                    'count' => (int) ($counts[$day->toDateString()] ?? 0),
                ];
            })
            ->all();
    }

    /**
     * Percentage change between two periods, or null when there is no base.
     */
    private function change(int $current, int $previous): ?int
    {
        if ($previous === 0) {
            return null;
        }

        return (int) round(($current - $previous) / $previous * 100);
    }
}
