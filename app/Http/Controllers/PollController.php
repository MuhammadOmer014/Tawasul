<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\ProfilePoll;
use App\Models\ProfilePollVote;
use App\Support\PublicProfiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response as InertiaResponse;

class PollController extends Controller
{
    /**
     * List the polls a card owner is running.
     */
    public function index(Request $request, string $key): InertiaResponse
    {
        $profile = $this->resolve($request);

        return inertia('public/polls', [
            'profile' => $this->owner($request, $profile),
            'polls' => $profile->polls()
                ->published()
                ->withCount('votes')
                ->get()
                ->map(fn (ProfilePoll $poll): array => [
                    'id' => $poll->id,
                    'question' => $poll->question,
                    'votes' => $poll->votes_count,
                    'closing' => $poll->closingLabel(),
                    'isOpen' => $poll->isOpen(),
                ])
                ->all(),
        ]);
    }

    /**
     * Show one poll with its running results.
     */
    public function show(Request $request, string $key, ProfilePoll $poll): InertiaResponse
    {
        $profile = $this->resolve($request);

        abort_unless($poll->profile_id === $profile->id && $poll->is_published, 404);

        return inertia('public/poll', [
            'profile' => $this->owner($request, $profile),
            'poll' => $this->results($poll, $request),
        ]);
    }

    /**
     * Record a visitor's answer.
     */
    public function vote(Request $request, string $key, ProfilePoll $poll): RedirectResponse
    {
        $profile = $this->resolve($request);

        abort_unless($poll->profile_id === $profile->id && $poll->is_published, 404);

        $validated = $request->validate([
            'option' => [
                'required',
                Rule::exists('profile_poll_options', 'id')->where('profile_poll_id', $poll->id),
            ],
        ]);

        if (! $poll->isOpen()) {
            throw ValidationException::withMessages([
                'option' => __('This poll has closed.'),
            ]);
        }

        // firstOrCreate rather than create: the unique index is what stops a
        // second vote, so a double submit is a no-op instead of an error.
        ProfilePollVote::firstOrCreate(
            [
                'profile_poll_id' => $poll->id,
                'visitor_id' => $request->user('visitor')->id,
            ],
            ['profile_poll_option_id' => $validated['option']],
        );

        return back()->with('status', __('Thanks for voting!'));
    }

    /**
     * The poll with each option's share of the vote.
     *
     * @return array<string, mixed>
     */
    private function results(ProfilePoll $poll, Request $request): array
    {
        $poll->load('options');

        $tally = $poll->votes()
            ->selectRaw('profile_poll_option_id, count(*) as total')
            ->groupBy('profile_poll_option_id')
            ->pluck('total', 'profile_poll_option_id');

        $total = (int) $tally->sum();

        $visitor = $request->user('visitor');

        $mine = $visitor === null ? null : $poll->votes()
            ->where('visitor_id', $visitor->id)
            ->value('profile_poll_option_id');

        return [
            'id' => $poll->id,
            'question' => $poll->question,
            'votes' => $total,
            'closing' => $poll->closingLabel(),
            'isOpen' => $poll->isOpen(),
            'votedFor' => $mine,
            'options' => $poll->options->map(function ($option) use ($tally, $total): array {
                $votes = (int) ($tally[$option->id] ?? 0);

                return [
                    'id' => $option->id,
                    'label' => $option->label,
                    'votes' => $votes,
                    // Rounded for display only; the bars are drawn from this
                    // so they can add up to slightly over or under 100.
                    'share' => $total === 0 ? 0 : (int) round($votes / $total * 100),
                ];
            })->all(),
        ];
    }

    /**
     * The card owner shown at the foot of a poll.
     *
     * @return array<string, mixed>
     */
    private function owner(Request $request, Profile $profile): array
    {
        return [
            'name' => $profile->name,
            'username' => $profile->user->username,
            'key' => PublicProfiles::key($request, $profile),
            'title' => $profile->title,
            'avatarUrl' => $profile->avatarUrl(),
            'avatarBackground' => $profile->avatar_background,
        ];
    }

    /**
     * The live profile behind the handle or code.
     */
    private function resolve(Request $request): Profile
    {
        return PublicProfiles::resolve($request, ['user']);
    }
}
