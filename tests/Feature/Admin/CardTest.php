<?php

namespace Tests\Feature\Admin;

use App\Enums\CardStatus;
use App\Models\Card;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\CardIssued;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    public function test_the_register_is_closed_to_everyone_but_a_super_admin(): void
    {
        $this->get('/admin/cards')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get('/admin/cards')
            ->assertForbidden();

        $this->actingAs(User::factory()->companyAdmin()->create())
            ->get('/admin/cards')
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get('/admin/cards')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/cards/index'));
    }

    public function test_creating_a_card_generates_its_serial_and_code_and_mails_it(): void
    {
        Notification::fake();

        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/cards', [
                'issued_to_name' => 'Layla Haddad',
                'issued_to_email' => 'layla@example.com',
                'type' => 'solo',
            ])
            ->assertRedirect();

        $card = Card::firstOrFail();

        $this->assertStringStartsWith(Card::SERIAL_PREFIX, $card->serial);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $card->activation_code);
        $this->assertNotNull($card->activation_token);
        $this->assertSame($admin->id, $card->created_by);
        $this->assertSame(CardStatus::Pending, $card->status());

        Notification::assertSentOnDemand(CardIssued::class);
    }

    public function test_a_serial_cannot_be_chosen_by_the_caller(): void
    {
        Notification::fake();

        // Otherwise whoever creates a card could collide with, or guess, one
        // that already exists.
        $this->actingAs($this->admin())
            ->post('/admin/cards', [
                'issued_to_email' => 'layla@example.com',
                'type' => 'solo',
                'serial' => 'TWS-CHOSEN1',
                'activation_code' => '000000',
            ]);

        $card = Card::firstOrFail();

        $this->assertNotSame('TWS-CHOSEN1', $card->serial);
        $this->assertNotSame('000000', $card->activation_code);
    }

    public function test_a_card_needs_a_recipient_address(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/cards', ['type' => 'solo'])
            ->assertSessionHasErrors('issued_to_email');

        $this->assertSame(0, Card::count());
    }

    public function test_the_activation_link_never_carries_the_code(): void
    {
        $card = Card::factory()->create(['activation_code' => '123456']);

        $this->assertStringNotContainsString('123456', $card->activationUrl());
        $this->assertStringContainsString($card->activation_token, $card->activationUrl());
    }

    public function test_status_follows_the_cards_timestamps(): void
    {
        $this->assertSame(CardStatus::Pending, Card::factory()->create()->status());
        $this->assertSame(CardStatus::Active, Card::factory()->activated()->create()->status());
        $this->assertSame(CardStatus::Blocked, Card::factory()->blocked()->create()->status());

        // Blocked wins over activated: a blocked card is not usable.
        $both = Card::factory()->activated()->blocked()->create();
        $this->assertSame(CardStatus::Blocked, $both->status());
    }

    public function test_a_card_can_be_blocked_and_unblocked(): void
    {
        $card = Card::factory()->activated()->create();

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/block")
            ->assertRedirect();

        $this->assertSame(CardStatus::Blocked, $card->refresh()->status());

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/unblock")
            ->assertRedirect();

        $this->assertSame(CardStatus::Active, $card->refresh()->status());
    }

    public function test_resending_replaces_the_code_so_the_old_mail_stops_working(): void
    {
        Notification::fake();

        $card = Card::factory()->create([
            'issued_to_email' => 'layla@example.com',
            'activation_code' => '111111',
        ]);

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/resend")
            ->assertRedirect();

        $this->assertNotSame('111111', $card->refresh()->activation_code);

        Notification::assertSentOnDemand(CardIssued::class);
    }

    public function test_an_activated_card_is_not_sent_again(): void
    {
        Notification::fake();

        $card = Card::factory()->activated()->create([
            'issued_to_email' => 'layla@example.com',
        ]);

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/resend")
            ->assertSessionHas('error');

        Notification::assertNothingSent();
    }

    public function test_the_register_can_be_filtered_by_status(): void
    {
        Card::factory()->count(2)->create();
        Card::factory()->activated()->create();
        Card::factory()->blocked()->create();

        $this->actingAs($this->admin())
            ->get('/admin/cards?status=pending')
            ->assertInertia(fn ($page) => $page
                ->where('counts.all', 4)
                ->where('counts.pending', 2)
                ->where('counts.active', 1)
                ->where('counts.blocked', 1)
                ->has('cards.data', 2)
            );
    }

    public function test_the_register_can_be_searched_by_serial_or_recipient(): void
    {
        Card::factory()->create(['issued_to_email' => 'layla@example.com']);
        Card::factory()->create(['issued_to_email' => 'omar@example.com']);

        $this->actingAs($this->admin())
            ->get('/admin/cards?search=layla')
            ->assertInertia(fn ($page) => $page->has('cards.data', 1));
    }

    public function test_a_profile_is_added_to_a_card_one_at_a_time(): void
    {
        $holder = User::factory()->create();
        $card = Card::factory()->activated()->create(['user_id' => $holder->id]);

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/profiles", [
                'name' => 'Layla Haddad',
                'title' => 'Product Designer',
                'type' => 'personal',
            ])
            ->assertRedirect();

        $profile = Profile::firstOrFail();

        $this->assertSame($card->id, $profile->card_id);
        $this->assertSame($holder->id, $profile->user_id);
        $this->assertSame(1, $card->profiles()->count());
    }

    public function test_profiles_cannot_be_added_before_the_card_is_claimed(): void
    {
        $card = Card::factory()->create();

        $this->actingAs($this->admin())
            ->post("/admin/cards/{$card->id}/profiles", [
                'name' => 'Layla Haddad',
                'type' => 'personal',
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Profile::count());
    }

    public function test_the_activation_code_is_never_sent_to_the_browser(): void
    {
        $card = Card::factory()->create(['activation_code' => '424242']);

        $this->actingAs($this->admin())
            ->get("/admin/cards/{$card->id}")
            ->assertOk()
            ->assertDontSee('424242');
    }
}
