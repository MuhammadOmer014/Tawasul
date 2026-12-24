<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\ProfilePoll;
use App\Models\ProfilePost;
use App\Models\ProfileInquiry;
use App\Models\ProfileReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * What visitors have left across all of one user's cards: the queries behind
 * the mobile app's inbox, dashboard and sync.
 */
class OwnerInbox
{
    /**
     * @return Builder<Appointment>
     */
    public static function appointments(User $user): Builder
    {
        return Appointment::query()
            ->whereIn('profile_id', $user->profiles()->select('id'))
            ->with('visitor:id,name,email')
            ->orderByDesc('scheduled_at');
    }

    /**
     * @return Builder<ProfileInquiry>
     */
    public static function inquiries(User $user): Builder
    {
        return ProfileInquiry::query()
            ->whereIn('profile_id', $user->profiles()->select('id'))
            ->latest('id');
    }

    /**
     * @return Builder<ProfileReview>
     */
    public static function reviews(User $user): Builder
    {
        return ProfileReview::query()
            ->whereIn('profile_id', $user->profiles()->select('id'))
            ->latest('id');
    }

    /**
     * The numbers on the dashboard and the badges.
     *
     * @return array<string, int|float|null>
     */
    public static function counts(User $user): array
    {
        $profileIds = $user->profiles()->select('id');

        return [
            'pendingBookings' => self::appointments($user)->where('status', 'pending')->count(),
            'confirmedBookings' => self::appointments($user)->where('status', 'confirmed')->count(),
            'unreadEnquiries' => self::inquiries($user)->whereNull('read_at')->count(),
            'reviews' => self::reviews($user)->count(),
            'averageRating' => ($average = self::reviews($user)->avg('rating')) === null
                ? null
                : round((float) $average, 1),
            'posts' => ProfilePost::whereIn('profile_id', $profileIds)->count(),
            'polls' => ProfilePoll::whereIn('profile_id', $profileIds)->count(),
        ];
    }
}
