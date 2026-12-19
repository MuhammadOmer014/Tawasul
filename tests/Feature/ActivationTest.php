<?php

namespace Tests\Feature;

use App\Enums\OnboardingStep;
use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_link_opens_the_code_prompt(): void
    {
        $card = Card::factory()->create(['issued_to_name' => 'Layla Haddad']);

        $this->get("/activate/{$card->activation_token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('activation/show')
                ->where('serial', $card->serial)
                ->where('issuedToName', 'Layla Haddad')
            );
    }

    public function test_the_prompt_never_carries_the_code(): void
    {
        $card = Card::factory()->create(['activation_code' => '424242']);

        $this->get("/activate/{$card->activation_token}")->assertDontSee('424242');
    }

    public function test_an_unknown_token_is_not_found(): void
    {
        $this->get('/activate/nonsense')->assertNotFound();
    }

    public function test_a_blocked_card_cannot_be_claimed(): void
    {
        $card = Card::factory()->blocked()->create();

        $this->get("/activate/{$card->activation_token}")->assertForbidden();
    }

    public function test_revisiting_a_used_link_says_the_card_is_already_active(): void
    {
        // The token is kept on claim precisely so this can be recognised; a
        // bare 404 here reads as though the link itself were wrong.
        $card = Card::factory()->create();
        $card->forceFill(['activated_at' => now(), 'activation_code' => null])->save();

        $this->get("/activate/{$card->activation_token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('activation/claimed')
                ->where('serial', $card->serial)
            );
    }

    public function test_the_holder_returning_to_their_own_link_is_sent_onward(): void
    {
        // Telling someone to sign in when they already are, to reach a card
        // that is already theirs, is a dead end.
        $user = User::factory()->create();
        $user->completeOnboarding();

        $card = Card::factory()->activated()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get("/activate/{$card->activation_token}")
            ->assertRedirect(route('dashboard'));
    }

    public function test_a_holder_who_never_finished_is_returned_to_the_wizard(): void
    {
        // The factory finishes onboarding by default, so this has to ask for
        // an account that genuinely stopped part-way.
        $user = User::factory()->onboarding(OnboardingStep::ProfileSetup)->create();
        $card = Card::factory()->activated()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get("/activate/{$card->activation_token}")
            ->assertRedirect(route($user->onboarding_step->route()));
    }

    public function test_someone_signed_in_as_the_wrong_account_is_told_why(): void
    {
        $owner = User::factory()->create();
        $card = Card::factory()->activated()->create(['user_id' => $owner->id]);

        $this->actingAs(User::factory()->create())
            ->get("/activate/{$card->activation_token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('activation/claimed')
                ->where('signedIn', true)
            );
    }

    public function test_a_card_cannot_be_claimed_twice(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);
        $card->forceFill(['activated_at' => now()])->save();

        $this->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertRedirect(route('login'));

        // The first owner keeps it.
        $this->assertNull($card->refresh()->user_id);
    }

    public function test_a_wrong_code_is_refused(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->post("/activate/{$card->activation_token}", ['code' => '999999'])
            ->assertSessionHasErrors('code');

        $this->assertNull($card->refresh()->activated_at);
    }

    public function test_a_wrong_code_puts_the_message_back_on_the_page(): void
    {
        // The session carrying the error is not enough: the page has to render
        // it, or the form silently does nothing.
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->from("/activate/{$card->activation_token}")
            ->post("/activate/{$card->activation_token}", ['code' => '999999'])
            ->assertRedirect("/activate/{$card->activation_token}");

        $this->followingRedirects()
            ->from("/activate/{$card->activation_token}")
            ->post("/activate/{$card->activation_token}", ['code' => '999999'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('activation/show')
                ->where('errors.code', 'That code does not match this card.')
            );
    }

    public function test_a_code_with_stray_spaces_still_works(): void
    {
        // People paste from an email, which brings whitespace with it.
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->post("/activate/{$card->activation_token}", ['code' => '  123456 '])
            ->assertSessionHasNoErrors();

        $this->assertNotNull(Card::find($card->id));
    }

    public function test_a_guest_is_sent_into_onboarding_with_the_card_held(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);

        // The card's own type answers the first step, so the wizard opens on
        // the next question rather than asking what the card already says.
        $this->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertRedirect(route('onboarding.category'))
            ->assertSessionHas('activation.card', $card->id);

        // Nothing is bound yet: there is no account to bind it to.
        $this->assertNull($card->refresh()->user_id);
    }

    public function test_a_signed_in_user_gains_the_card_straight_away(): void
    {
        $user = User::factory()->create();
        $user->completeOnboarding();

        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->actingAs($user)
            ->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertRedirect(route('dashboard'));

        $card->refresh();

        $this->assertSame($user->id, $card->user_id);
        $this->assertNotNull($card->activated_at);
        // Spent once the card is claimed, so the same digits cannot be reused.
        $this->assertNull($card->activation_code);
        // The token stays: it is a lookup key, not a secret, and keeping
        // it lets a revisit be answered properly.
        $this->assertNotNull($card->activation_token);
    }

    public function test_a_holder_whose_only_card_is_blocked_loses_access(): void
    {
        $user = User::factory()->create();
        $user->completeOnboarding();

        $card = Card::factory()->activated()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $card->forceFill(['locked_at' => now()])->save();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_a_holder_with_one_working_card_keeps_access(): void
    {
        $user = User::factory()->create();
        $user->completeOnboarding();

        Card::factory()->activated()->blocked()->create(['user_id' => $user->id]);
        Card::factory()->activated()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_someone_who_never_had_a_card_is_untouched(): void
    {
        // Self sign-up issues no card, and blocking is not aimed at it.
        $user = User::factory()->create();
        $user->completeOnboarding();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
