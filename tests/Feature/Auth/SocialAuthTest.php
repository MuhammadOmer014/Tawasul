<?php

namespace Tests\Feature\Auth;

use App\Enums\OnboardingStep;
use App\Models\User;
use App\Notifications\EmailTwoFactorCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google', [
            'client_id' => 'id',
            'client_secret' => 'secret',
        ]);
    }

    /**
     * Stand in for the provider, handing back the account it would return.
     *
     * @param  array<string, mixed>  $raw
     */
    private function pretendGoogleReturns(
        string $id = 'g-1',
        string $name = 'Layla Haddad',
        ?string $email = 'layla@example.com',
        array $raw = ['email_verified' => true],
    ): void {
        $account = (new SocialiteUser)->setRaw($raw)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.com/a.png',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->andReturn($account);

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);

        $this->app->instance(Factory::class, $factory);
    }

    public function test_a_configured_provider_hands_the_owner_off_to_it(): void
    {
        $this->get('/auth/google')->assertRedirectContains('accounts.google.com');
    }

    public function test_a_provider_without_credentials_says_so(): void
    {
        config()->set('services.google', ['client_id' => null, 'client_secret' => null]);

        $this->from('/login')
            ->get('/auth/google')
            ->assertRedirect('/login')
            ->assertSessionHas('error', 'Google sign-in is not available yet.');
    }

    public function test_an_unknown_provider_is_not_found(): void
    {
        $this->get('/auth/github')->assertNotFound();
        $this->get('/auth/github/callback')->assertNotFound();
    }

    public function test_a_new_owner_gets_an_account_and_starts_onboarding(): void
    {
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')
            ->assertRedirect(route(OnboardingStep::AccountType->route()));

        $user = User::where('email', 'layla@example.com')->firstOrFail();

        $this->assertSame('google', $user->social_provider);
        $this->assertSame('g-1', $user->social_id);
        $this->assertNull($user->password);
        // Google has already checked the address, so ours would add nothing.
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_coming_back_a_second_time_reuses_the_account(): void
    {
        $this->pretendGoogleReturns();
        $this->get('/auth/google/callback');

        $this->post('/logout');

        $this->pretendGoogleReturns();
        $this->get('/auth/google/callback');

        $this->assertSame(1, User::count());
    }

    public function test_a_finished_owner_lands_on_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'layla@example.com',
            'social_provider' => 'google',
            'social_id' => 'g-1',
            'onboarding_step' => OnboardingStep::Completed,
            'onboarding_completed_at' => now(),
        ]);

        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_verified_address_links_to_the_existing_password_account(): void
    {
        $user = User::factory()->create(['email' => 'layla@example.com']);

        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback');

        $this->assertSame(1, User::count());
        $this->assertSame('google', $user->refresh()->social_provider);
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_unverified_address_never_takes_over_an_account(): void
    {
        // Otherwise anyone who can type an address into a provider's sign-up
        // form would be handed the account that already uses it.
        $user = User::factory()->create(['email' => 'layla@example.com']);

        $this->pretendGoogleReturns(raw: []);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertNull($user->refresh()->social_provider);
        $this->assertGuest();
    }

    public function test_a_signed_in_owner_has_no_use_for_the_flow(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/auth/google')
            ->assertRedirect();
    }

    public function test_an_owner_with_an_authenticator_app_still_owes_its_code(): void
    {
        $user = User::factory()->withTwoFactor()->create([
            'social_provider' => 'google',
            'social_id' => 'g-1',
        ]);
        $this->pretendGoogleReturns();
        Notification::fake();

        $this->get('/auth/google/callback')->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
        $this->assertSame($user->id, session('login.id'));
        Notification::assertNothingSent();
    }

    public function test_an_owner_with_email_codes_is_mailed_one_and_signs_in_with_it(): void
    {
        $user = User::factory()->create([
            'social_provider' => 'google',
            'social_id' => 'g-1',
            'two_factor_email_enabled_at' => now(),
        ]);
        $this->pretendGoogleReturns();
        Notification::fake();

        $this->get('/auth/google/callback')->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $code = null;
        Notification::assertSentTo($user, EmailTwoFactorCode::class, function (EmailTwoFactorCode $sent) use (&$code) {
            $code = $sent->code;

            return true;
        });

        $this->post(route('two-factor.email.store'), ['email_code' => $code]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_adopting_an_account_by_email_still_asks_for_its_code(): void
    {
        User::factory()->withTwoFactor()->create(['email' => 'layla@example.com']);
        $this->pretendGoogleReturns();

        $this->get('/auth/google/callback')->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
    }
}
