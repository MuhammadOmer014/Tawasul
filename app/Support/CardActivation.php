<?php

namespace App\Support;

use App\Models\Card;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * The card a guest is part-way through claiming.
 *
 * Onboarding runs signed out, so a card proved before the account exists has
 * to wait in the session until there is a user to bind it to.
 */
final class CardActivation
{
    /**
     * The session key holding the proved card.
     */
    private const KEY = 'activation.card';

    public function __construct(private readonly Request $request) {}

    /**
     * Remember that this card has been proved.
     */
    public function remember(Card $card): void
    {
        $this->request->session()->put(self::KEY, $card->id);
    }

    /**
     * The card waiting to be bound, if there is one.
     */
    public function pending(): ?Card
    {
        $id = $this->request->session()->get(self::KEY);

        return is_int($id) ? Card::find($id) : null;
    }

    /**
     * Hand the card to its new owner.
     *
     * The code is cleared on the way through: it has done its job, and a card
     * already claimed should not be claimable again with the same digits.
     *
     * The token stays. It is only a lookup key, not a secret, and keeping it
     * is what lets someone who revisits their activation link be told the card
     * is already theirs rather than shown a bare 404.
     */
    public function claim(Card $card, User $user): void
    {
        $card->forceFill([
            'user_id' => $user->id,
            'activated_at' => $card->activated_at ?? now(),
            'activation_code' => null,
        ])->save();

        $this->forget();
    }

    /**
     * Bind whatever is waiting in the session to a freshly created account.
     */
    public function claimPendingFor(User $user): ?Card
    {
        $card = $this->pending();

        if ($card !== null) {
            $this->claim($card, $user);
        }

        return $card;
    }

    /**
     * Drop the pending card.
     */
    public function forget(): void
    {
        $this->request->session()->forget(self::KEY);
    }
}
