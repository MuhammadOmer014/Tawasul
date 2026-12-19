<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CardStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CardProfileRequest;
use App\Http\Requests\Admin\CardRequest;
use App\Models\Card;
use App\Models\Profile;
use App\Notifications\CardIssued;
use App\Support\TableSort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Response as InertiaResponse;

/**
 * Issuing and policing the cards the platform hands out.
 */
class CardController extends Controller
{
    /**
     * The card register, filtered and searched.
     */
    public function index(Request $request): InertiaResponse
    {
        $status = CardStatus::tryFrom($request->string('status')->toString());
        $search = trim($request->string('search')->toString());

        $query = Card::query()
            ->with(['user:id,name,email', 'issuer:id,name'])
            ->withCount('profiles')
            ->when($status !== null, fn ($query) => $query->ofStatus($status))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('serial', 'like', "%{$search}%")
                    ->orWhere('issued_to_email', 'like', "%{$search}%")
                    ->orWhere('issued_to_name', 'like', "%{$search}%")
            ));

        $sort = TableSort::apply($query, $request, [
            'serial' => 'cards.serial',
            'profiles' => 'profiles_count',
            'issued' => 'cards.created_at',
        ]);

        $cards = $query->paginate(15)->withQueryString();

        return inertia('admin/cards/index', [
            'cards' => $cards->through(fn (Card $card): array => $this->summarise($card)),
            'filters' => ['status' => $status?->value, 'search' => $search, ...$sort],
            'statuses' => CardStatus::options(),
            'counts' => [
                'all' => Card::count(),
                'pending' => Card::ofStatus(CardStatus::Pending)->count(),
                'active' => Card::ofStatus(CardStatus::Active)->count(),
                'blocked' => Card::ofStatus(CardStatus::Blocked)->count(),
            ],
        ]);
    }

    /**
     * One card, with the profiles sitting on it.
     */
    public function show(Card $card): InertiaResponse
    {
        $card->load(['user:id,name,email', 'issuer:id,name', 'profiles']);

        return inertia('admin/cards/show', [
            'card' => [
                ...$this->summarise($card),
                'activationUrl' => $card->activationUrl(),
                'profiles' => $card->profiles->map(fn (Profile $profile): array => [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'title' => $profile->title,
                    'type' => $profile->type,
                    'isActive' => $profile->is_active,
                ])->all(),
            ],
        ]);
    }

    /**
     * Create a card and post it to whoever it is for.
     */
    public function store(CardRequest $request): RedirectResponse
    {
        $card = Card::create([
            ...$request->validated(),
            'serial' => Card::generateSerial(),
            'activation_code' => Card::generateActivationCode(),
            'activation_token' => Str::random(48),
            'created_by' => $request->user('web')->id,
        ]);

        $this->send($card);

        return to_route('admin.cards.show', $card)
            ->with('status', __('Card :serial created and sent.', ['serial' => $card->serial]));
    }

    /**
     * Send the activation mail again, with a fresh code.
     */
    public function resend(Card $card): RedirectResponse
    {
        if ($card->isActivated()) {
            return back()->with('error', __('That card has already been activated.'));
        }

        // A new code each time, so a leaked earlier mail stops working.
        $card->forceFill([
            'activation_code' => Card::generateActivationCode(),
            'activation_token' => Str::random(48),
        ])->save();

        $this->send($card);

        return back()->with('status', __('Activation email sent again.'));
    }

    /**
     * Stop the card working.
     */
    public function block(Card $card): RedirectResponse
    {
        $card->forceFill(['locked_at' => now()])->save();

        return back()->with('status', __('Card :serial blocked.', ['serial' => $card->serial]));
    }

    /**
     * Let the card work again.
     */
    public function unblock(Card $card): RedirectResponse
    {
        $card->forceFill(['locked_at' => null])->save();

        return back()->with('status', __('Card :serial unblocked.', ['serial' => $card->serial]));
    }

    /**
     * Add one profile to a card.
     *
     * One at a time by design: the form takes a single profile, so there is no
     * bulk path to get several onto a card at once.
     */
    public function storeProfile(CardProfileRequest $request, Card $card): RedirectResponse
    {
        if ($card->user_id === null) {
            return back()->with('error', __('Activate the card before adding profiles to it.'));
        }

        $card->profiles()->create([
            ...$request->validated(),
            'user_id' => $card->user_id,
            'code' => Profile::generateCode(),
        ]);

        return back()->with('status', __('Profile added.'));
    }

    /**
     * Post the activation mail to the address the card was issued to.
     */
    private function send(Card $card): void
    {
        if ($card->issued_to_email === null) {
            return;
        }

        Notification::route('mail', $card->issued_to_email)
            ->notify(new CardIssued($card));
    }

    /**
     * The shape the card takes in the register.
     *
     * @return array<string, mixed>
     */
    private function summarise(Card $card): array
    {
        return [
            'id' => $card->id,
            'serial' => $card->serial,
            'type' => $card->type,
            'status' => $card->status()->value,
            'statusLabel' => $card->status()->label(),
            'issuedToName' => $card->issued_to_name,
            'issuedToEmail' => $card->issued_to_email,
            'holder' => $card->user === null ? null : [
                'id' => $card->user->id,
                'name' => $card->user->name,
                'email' => $card->user->email,
            ],
            'issuedBy' => $card->issuer?->name,
            'profileCount' => $card->profiles_count ?? $card->profiles()->count(),
            'activatedAt' => $card->activated_at?->toDayDateTimeString(),
            'createdAt' => $card->created_at?->toDayDateTimeString(),
        ];
    }
}
