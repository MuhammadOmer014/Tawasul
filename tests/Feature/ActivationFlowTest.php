<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_card_answers_the_account_type_question_for_you(): void
    {
        // Asserting the redirect is issued is not enough: the onboarding guard
        // could still bounce a guest somewhere else on arrival.
        $card = Card::factory()->create([
            'type' => 'solo',
            'activation_code' => '123456',
        ]);

        $this->followingRedirects()
            ->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertOk()
            // Straight past "what kind of card is this": the card knows.
            ->assertInertia(fn ($page) => $page->component('onboarding/category'));

        $this->assertSame('solo', session('onboarding.draft')['account_type']);
    }

    public function test_a_business_card_skips_the_same_question(): void
    {
        $card = Card::factory()->create([
            'type' => 'company',
            'activation_code' => '123456',
        ]);

        $this->followingRedirects()
            ->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('onboarding/category'));

        $this->assertSame('company', session('onboarding.draft')['account_type']);
    }

    public function test_going_back_to_the_type_step_shows_what_the_card_chose(): void
    {
        // Skipped is not the same as locked: someone can still walk back.
        $card = Card::factory()->create([
            'type' => 'solo',
            'activation_code' => '123456',
        ]);

        $this->post("/activate/{$card->activation_token}", ['code' => '123456']);

        $this->get('/onboarding/account-type')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('onboarding/account-type'));
    }

    public function test_the_card_is_still_held_when_the_wizard_opens(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->followingRedirects()
            ->post("/activate/{$card->activation_token}", ['code' => '123456'])
            ->assertOk();

        $this->assertSame($card->id, session('activation.card'));
    }

    public function test_walking_on_from_the_first_step_keeps_the_card(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->post("/activate/{$card->activation_token}", ['code' => '123456']);

        $this->followingRedirects()
            ->post('/onboarding/account-type', ['account_type' => 'solo'])
            ->assertOk();

        $this->assertSame($card->id, session('activation.card'));
    }

    public function test_the_card_binds_to_the_account_the_wizard_creates(): void
    {
        // Holding the card in the session is only worth doing if it ends up
        // on the account and the profile the wizard builds.
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->post("/activate/{$card->activation_token}", ['code' => '123456']);

        $this->withSession([
            'onboarding.draft' => [
                'step' => 'account',
                'account_type' => 'solo',
                'name' => 'Layla Haddad',
                'email' => 'layla@example.com',
                'username' => 'layla',
                'title' => 'Product Designer',
            ],
        ])->post('/onboarding/account', [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => 'on',
        ])->assertRedirect();

        $user = User::where('email', 'layla@example.com')->firstOrFail();
        $card->refresh();

        $this->assertSame($user->id, $card->user_id);
        $this->assertNotNull($card->activated_at);
        // Spent on the way through, so the same digits cannot claim it again.
        $this->assertNull($card->activation_code);

        $profile = $user->profiles()->firstOrFail();
        $this->assertSame($card->id, $profile->card_id);

        // And the session no longer holds a card waiting to be bound.
        $this->assertNull(session('activation.card'));
    }

    public function test_a_wizard_run_without_a_card_still_works(): void
    {
        // Self sign-up issues no card, and must not be broken by the binding.
        $this->withSession([
            'onboarding.draft' => [
                'step' => 'account',
                'account_type' => 'solo',
                'name' => 'Omar Aziz',
                'email' => 'omar@example.com',
                'username' => 'omar',
            ],
        ])->post('/onboarding/account', [
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'terms' => 'on',
        ])->assertRedirect();

        $user = User::where('email', 'omar@example.com')->firstOrFail();

        $this->assertNull($user->profiles()->firstOrFail()->card_id);
    }
}
