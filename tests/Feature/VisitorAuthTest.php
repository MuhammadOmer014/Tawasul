<?php

namespace Tests\Feature;

use App\Models\Visitor;
use App\Support\SocialProviders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class VisitorAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_three_providers_are_always_offered(): void
    {
        $this->assertSame(
            ['google', 'apple', 'facebook'],
            array_column(SocialProviders::all(), 'key'),
        );
    }

    public function test_a_provider_is_marked_configured_once_it_has_credentials(): void
    {
        config()->set('services.google', ['client_id' => null, 'client_secret' => null]);
        $this->assertFalse(SocialProviders::isConfigured('google'));

        config()->set('services.google', ['client_id' => 'id', 'client_secret' => 'secret']);
        $this->assertTrue(SocialProviders::isConfigured('google'));

        $this->assertTrue(
            collect(SocialProviders::all())->firstWhere('key', 'google')['configured'],
        );
    }

    public function test_a_provider_without_credentials_says_so_instead_of_redirecting(): void
    {
        config()->set('services.google', ['client_id' => null, 'client_secret' => null]);

        $this->from('/@layla')
            ->get('/visitor/auth/google')
            ->assertRedirect('/@layla')
            ->assertSessionHas('visitorError', 'Google sign-in is not available yet.');
    }

    public function test_an_unknown_provider_is_never_offered(): void
    {
        // Even if something ends up in the services config under that name.
        config()->set('services.github', ['client_id' => 'id', 'client_secret' => 'secret']);

        $this->assertFalse(SocialProviders::isConfigured('github'));

        $this->get('/visitor/auth/github')->assertNotFound();
        $this->get('/visitor/auth/github/callback')->assertNotFound();
    }

    public function test_a_configured_provider_hands_off_to_it(): void
    {
        config()->set('services.google', [
            'client_id' => 'id',
            'client_secret' => 'secret',
            'redirect' => '/visitor/auth/google/callback',
        ]);

        $response = $this->get('/visitor/auth/google');

        $response->assertRedirectContains('accounts.google.com');
    }

    /**
     * Sign in through a faked Google, starting from the given page.
     */
    private function signInFrom(string $host, string $page): TestResponse
    {
        config()->set('services.google', ['client_id' => 'id', 'client_secret' => 'secret']);

        $account = (new SocialiteUser)->map([
            'id' => 'g-1', 'name' => 'Rami Nassar', 'email' => 'rami@example.com', 'avatar' => null,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($account);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get("{$host}/visitor/auth/google", ['Referer' => "{$host}{$page}"]);

        return $this->get("{$host}/visitor/auth/google/callback?code=x&state=y");
    }

    public function test_signing_in_returns_to_the_booking_step_on_any_address(): void
    {
        // Not the APP_URL host: opened on localhost while developing.
        $this->signInFrom('http://127.0.0.1:8010', '/@layla/book?date=2026-08-06&time=11:30')
            ->assertRedirect('http://127.0.0.1:8010/@layla/book?date=2026-08-06&time=11:30');

        $this->assertAuthenticated('visitor');
    }

    public function test_signing_in_never_returns_to_another_site(): void
    {
        config()->set('services.google', ['client_id' => 'id', 'client_secret' => 'secret']);

        $account = (new SocialiteUser)->map(['id' => 'g-1', 'name' => 'Rami', 'email' => null, 'avatar' => null]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        $provider->shouldReceive('user')->andReturn($account);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/visitor/auth/google', ['Referer' => 'https://evil.test/phish']);

        $this->get('/visitor/auth/google/callback?code=x&state=y')
            ->assertRedirect(url('/'));
    }

    public function test_a_visitor_can_sign_out(): void
    {
        $visitor = Visitor::create([
            'provider' => 'google',
            'provider_id' => 'g-1',
            'name' => 'Rami Nassar',
        ]);

        $this->actingAs($visitor, 'visitor')
            ->post('/visitor/logout')
            ->assertRedirect();

        $this->assertGuest('visitor');
    }
}
