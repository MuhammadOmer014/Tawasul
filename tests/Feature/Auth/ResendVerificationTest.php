<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ResendVerificationTest extends TestCase
{
    use RefreshDatabase;

    private const SAME_ANSWER = 'If that address needs verifying, we have sent it a new link.';

    public function test_the_page_is_reachable_while_signed_out(): void
    {
        $this->get('/verify-email')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('auth/resend-verification'));
    }

    public function test_an_unverified_account_is_sent_a_link(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create(['email' => 'layla@example.com']);

        $this->post('/verify-email', ['email' => 'layla@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', self::SAME_ANSWER);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_an_account_that_is_already_verified_is_sent_nothing(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'layla@example.com']);

        $this->post('/verify-email', ['email' => 'layla@example.com'])
            ->assertSessionHas('status', self::SAME_ANSWER);

        Notification::assertNothingSentTo($user);
    }

    public function test_an_address_with_no_account_gets_the_same_answer(): void
    {
        Notification::fake();

        // Anything else would turn this into a way to find out who has an
        // account here.
        $this->post('/verify-email', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', self::SAME_ANSWER);

        Notification::assertNothingSent();
    }

    public function test_the_address_still_has_to_be_an_address(): void
    {
        $this->post('/verify-email', ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
    }

    public function test_someone_already_signed_in_is_sent_elsewhere(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/verify-email')
            ->assertRedirect();
    }
}
