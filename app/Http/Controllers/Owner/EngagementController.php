<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Concerns\ChangesAppointments;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Profile;
use App\Models\ProfileInquiry;
use App\Models\ProfilePoll;
use App\Models\ProfilePollOption;
use App\Models\ProfileReview;
use App\Support\CalendarLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Response as InertiaResponse;

/**
 * The things visitors leave behind: bookings, votes, ratings and messages.
 *
 * All four are read-only for the visitor once submitted; this is where the
 * owner acts on them.
 */
class EngagementController extends Controller
{
    use ChangesAppointments;

    /**
     * Bookings taken against the owner's calendar.
     */
    public function appointments(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $appointments = $profile->appointments()
            ->with(['visitor:id,name,email', 'profile'])
            ->orderByDesc('scheduled_at')
            ->get();

        return inertia('owner/engagement/appointments', [
            'appointments' => $appointments->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'date' => $appointment->scheduled_at->translatedFormat(__('l, F j, Y')),
                'time' => $appointment->scheduled_at->translatedFormat(__('g:i A')),
                'isPast' => $appointment->isPast(),
                'status' => $appointment->status,
                'name' => $appointment->guest_name ?? $appointment->visitor?->name,
                'email' => $appointment->guest_email ?? $appointment->visitor?->email,
                'phone' => $appointment->guest_phone,
                'bookedWithAccount' => $appointment->visitor_id !== null,
                'service' => $appointment->service_name,
                // For the reschedule form.
                'scheduledDate' => $appointment->scheduled_at->toDateString(),
                'scheduledTime' => $appointment->scheduled_at->format('H:i'),
                'googleCalendarUrl' => CalendarLinks::forOwner($appointment),
            ])->all(),
        ]);
    }

    /**
     * Confirm, cancel or complete a booking, or move it to another time.
     */
    public function updateAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authoriseAppointment($request, $appointment);

        return $this->changeAppointment($request, $appointment);
    }

    /**
     * Email the booker a reminder now.
     */
    public function remindAppointment(Request $request, Appointment $appointment): RedirectResponse
    {
        // Any profile of theirs, not just the current one: the dashboard
        // lists bookings from all of them.
        abort_unless($request->user('web')->profiles()->whereKey($appointment->profile_id)->exists(), 403);

        return $this->sendReminder($appointment);
    }

    /**
     * The owner's polls, with how the vote is going.
     */
    public function polls(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $polls = $profile->polls()->with('options')->withCount('votes')->get();

        return inertia('owner/engagement/polls', [
            'polls' => $polls->map(fn (ProfilePoll $poll): array => [
                'id' => $poll->id,
                'question' => $poll->question,
                'votes' => $poll->votes_count,
                'closing' => $poll->closingLabel(),
                'isOpen' => $poll->isOpen(),
                'isPublished' => $poll->is_published,
                'options' => $poll->options->map(fn (ProfilePollOption $option): array => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'votes' => $option->votes()->count(),
                ])->all(),
            ])->all(),
        ]);
    }

    /**
     * Ask a new question.
     */
    public function storePoll(Request $request): RedirectResponse
    {
        $profile = $this->currentProfile($request);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            // Two answers is the least that makes a poll a poll.
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*' => ['required', 'string', 'max:120'],
            'closes_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        DB::transaction(function () use ($profile, $validated): void {
            $poll = $profile->polls()->create([
                'question' => $validated['question'],
                'expires_at' => isset($validated['closes_in_days'])
                    ? now()->addDays($validated['closes_in_days'])
                    : null,
                'position' => (int) $profile->polls()->max('position') + 1,
                'is_published' => true,
            ]);

            foreach (array_values($validated['options']) as $position => $label) {
                $poll->options()->create(['label' => $label, 'position' => $position]);
            }
        });

        return back()->with('status', __('Poll created.'));
    }

    /**
     * Show or hide a poll.
     */
    public function togglePoll(Request $request, ProfilePoll $poll): RedirectResponse
    {
        $this->authorisePoll($request, $poll);

        $poll->forceFill(['is_published' => ! $poll->is_published])->save();

        return back()->with('status', $poll->is_published
            ? __('Poll published.')
            : __('Poll hidden.'));
    }

    /**
     * Close a poll early.
     */
    public function closePoll(Request $request, ProfilePoll $poll): RedirectResponse
    {
        $this->authorisePoll($request, $poll);

        $poll->forceFill(['expires_at' => now()])->save();

        return back()->with('status', __('Poll closed.'));
    }

    /**
     * Delete a poll and everything cast in it.
     */
    public function destroyPoll(Request $request, ProfilePoll $poll): RedirectResponse
    {
        $this->authorisePoll($request, $poll);

        $poll->delete();

        return back()->with('status', __('Poll deleted.'));
    }

    /**
     * Ratings left on the card, approved and waiting.
     */
    public function reviews(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $reviews = $profile->reviews()->get();

        return inertia('owner/engagement/reviews', [
            'reviews' => $reviews->map(fn (ProfileReview $review): array => [
                'id' => $review->id,
                'author' => $review->author_name,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'response' => $review->response,
                'isPublished' => $review->is_published,
                'date' => $review->created_at?->diffForHumans(),
            ])->all(),
            'waiting' => $reviews->where('is_published', false)->count(),
        ]);
    }

    /**
     * Approve a review, or take it back down.
     */
    public function toggleReview(Request $request, ProfileReview $review): RedirectResponse
    {
        $this->authoriseReview($request, $review);

        $review->forceFill(['is_published' => ! $review->is_published])->save();

        return back()->with('status', $review->is_published
            ? __('Review approved.')
            : __('Review hidden.'));
    }

    /**
     * Reply to a review in public.
     */
    public function respondToReview(Request $request, ProfileReview $review): RedirectResponse
    {
        $this->authoriseReview($request, $review);

        $validated = $request->validate([
            'response' => ['required', 'string', 'max:1000'],
        ]);

        $review->forceFill([
            'response' => $validated['response'],
            'responded_at' => now(),
        ])->save();

        return back()->with('status', __('Reply saved.'));
    }

    /**
     * Messages sent from the enquiry tab.
     */
    public function inquiries(Request $request): InertiaResponse
    {
        $profile = $this->currentProfile($request);

        $inquiries = $profile->inquiries()->get();

        // Opening the inbox is reading it: what was new is shown as new this
        // once, and stops counting as unread everywhere else.
        $profile->inquiries()->whereNull('read_at')->update(['read_at' => now()]);

        return inertia('owner/engagement/inquiries', [
            'inquiries' => $inquiries
                ->map(fn (ProfileInquiry $inquiry): array => [
                    'id' => $inquiry->id,
                    'isUnread' => $inquiry->read_at === null,
                    'name' => $inquiry->name,
                    'email' => $inquiry->email,
                    'phone' => $inquiry->phone,
                    'message' => $inquiry->message,
                    'date' => $inquiry->created_at?->diffForHumans(),
                ])->all(),
        ]);
    }

    /**
     * The profile the owner is acting as.
     */
    private function currentProfile(Request $request): Profile
    {
        $user = $request->user('web');

        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();

        abort_if($profile === null, 404);

        return $profile;
    }

    private function authoriseAppointment(Request $request, Appointment $appointment): void
    {
        abort_unless($appointment->profile_id === $this->currentProfile($request)->id, 403);
    }

    private function authorisePoll(Request $request, ProfilePoll $poll): void
    {
        abort_unless($poll->profile_id === $this->currentProfile($request)->id, 403);
    }

    private function authoriseReview(Request $request, ProfileReview $review): void
    {
        abort_unless($review->profile_id === $this->currentProfile($request)->id, 403);
    }
}
