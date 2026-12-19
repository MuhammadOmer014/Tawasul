<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Profile;
use App\Models\ProfileInquiry;
use App\Models\ProfilePoll;
use App\Models\ProfilePost;
use App\Models\ProfileReview;
use App\Support\AppointmentReminders;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * A card owner's home: what visitors have done across every profile they
 * hold, and what needs their attention next.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): InertiaResponse
    {
        $user = $request->user('web');
        $profileIds = $user->profiles()->pluck('id');
        $current = $user->currentProfile()->first() ?? $user->profiles()->first();

        $appointments = Appointment::whereIn('profile_id', $profileIds);
        $inquiries = ProfileInquiry::whereIn('profile_id', $profileIds);
        $reviews = ProfileReview::whereIn('profile_id', $profileIds);

        return inertia('dashboard', [
            'currentProfile' => $current === null ? null : [
                'id' => $current->id,
                'name' => $current->name,
                'title' => $current->title,
                'avatarUrl' => $current->avatarUrl(),
                'isActive' => $current->is_active,
            ],
            'publicUrl' => $user->username !== null ? url('@'.$user->username) : null,
            'stats' => [
                'profiles' => $profileIds->count(),
                'upcomingAppointments' => (clone $appointments)
                    ->where('scheduled_at', '>=', now())
                    ->where('status', 'confirmed')
                    ->count(),
                'unreadInquiries' => (clone $inquiries)->whereNull('read_at')->count(),
                'inquiries' => (clone $inquiries)->count(),
                'reviews' => (clone $reviews)->count(),
                'averageRating' => round((float) (clone $reviews)->avg('rating'), 1),
                'posts' => ProfilePost::whereIn('profile_id', $profileIds)->count(),
                'polls' => ProfilePoll::whereIn('profile_id', $profileIds)->count(),
            ],
            // What is coming up, and where each booker's reminder stands.
            // Fetched a little wide and trimmed on each owner's own clock.
            'upcoming' => (clone $appointments)
                ->with(['visitor:id,name,email', 'profile'])
                ->where('scheduled_at', '>=', now()->subHours(15))
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('scheduled_at')
                ->limit(30)
                ->get()
                ->reject(fn (Appointment $appointment): bool => $appointment->isPast())
                ->take(6)
                ->values()
                ->map(fn (Appointment $appointment): array => [
                    'id' => $appointment->id,
                    'name' => $appointment->guest_name ?? ($appointment->visitor_id !== null ? $appointment->visitor->name : __('Guest')),
                    'service' => $appointment->service_name,
                    'day' => $appointment->scheduled_at->translatedFormat(__('D')),
                    'dayNumber' => $appointment->scheduled_at->day,
                    'date' => $appointment->scheduled_at->translatedFormat(__('D, M j')),
                    'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
                    'status' => $appointment->status,
                    'reminder' => $this->reminder($appointment),
                    // Answered from the profile it was booked on.
                    'profileId' => $appointment->profile_id,
                ])->all(),
            'remindersSent' => (clone $appointments)
                ->where('reminded_at', '>=', now()->subDays(7))
                ->count(),
            'latestInquiries' => (clone $inquiries)
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (ProfileInquiry $inquiry): array => [
                    'id' => $inquiry->id,
                    'name' => $inquiry->name,
                    'message' => str($inquiry->message)->limit(90)->toString(),
                    'isUnread' => $inquiry->read_at === null,
                    'received' => $inquiry->created_at?->diffForHumans(),
                ])->all(),
            'latestReviews' => (clone $reviews)
                ->latest('id')
                ->limit(3)
                ->get()
                ->map(fn (ProfileReview $review): array => [
                    'id' => $review->id,
                    'author' => $review->author_name,
                    'rating' => $review->rating,
                    'comment' => str($review->comment)->limit(120)->toString(),
                    'received' => $review->created_at?->diffForHumans(),
                ])->all(),
            'hasProfiles' => $profileIds->isNotEmpty(),
            'isAdmin' => $user->isSuperAdmin(),
        ]);
    }

    /**
     * Where a booking's reminder stands, for the dashboard.
     *
     * @return array{state: string, at: string|null}
     */
    private function reminder(Appointment $appointment): array
    {
        if ($appointment->status !== 'confirmed') {
            // Reminders only go out once it is confirmed.
            return ['state' => 'awaiting', 'at' => null];
        }

        if ($appointment->bookerEmail() === null) {
            return ['state' => 'no_email', 'at' => null];
        }

        if ($appointment->reminded_soon_at !== null) {
            return ['state' => 'sent', 'at' => $appointment->reminded_soon_at->diffForHumans()];
        }

        if ($appointment->reminded_at !== null) {
            return ['state' => 'sent', 'at' => $appointment->reminded_at->diffForHumans()];
        }

        // On the owner's clock, like the appointment itself.
        $due = $appointment->scheduled_at->copy()->subHours(AppointmentReminders::DAY_HOURS);

        return $due->greaterThan($appointment->localNow())
            ? ['state' => 'scheduled', 'at' => $due->translatedFormat(__('D, M j')).' · '.$due->translatedFormat(__('g:i A'))]
            : ['state' => 'due', 'at' => null];
    }
}
