<?php

namespace Tests\Feature\Auth;

use App\Models\TrustedDevice;
use App\Models\User;
use App\Notifications\EmailTwoFactorCode;
use App\Support\TrustedDevices;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class TrustedDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
        Notification::fake();
    }

    private function emailUser(): User
    {
        return User::factory()->create(['two_factor_email_enabled_at' => now()]);
    }

    /**
     * Sign in with the password, then the emailed code, returning the
     * "trusted device" cookie value if one was set.
     */
    private function passTwoStep(User $user, bool $trust): ?string
    {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        $code = null;
        Notification::assertSentTo($user, EmailTwoFactorCode::class, function (EmailTwoFactorCode $sent) use (&$code) {
            $code = $sent->code;

            return true;
        });

        $response = $this->post(route('two-factor.email.store'), [
            'email_code' => $code,
            'trust_device' => $trust ? '1' : '0',
        ]);

        $this->assertAuthenticatedAs($user);

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === TrustedDevices::COOKIE);

        return $cookie ? CookieValuePrefix::remove(decrypt($cookie->getValue(), false)) : null;
    }

    private function signOut(): void
    {
        auth()->logout();
        $this->flushSession();
        Notification::fake();
    }

    public function test_ticking_trust_skips_the_code_next_time(): void
    {
        $user = $this->emailUser();
        $cookie = $this->passTwoStep($user, trust: true);

        $this->assertNotNull($cookie);
        $this->assertSame(1, $user->trustedDevices()->count());
        $this->assertStringNotContainsString(
            $user->trustedDevices()->value('token_hash'),
            $cookie,
            'Only the hash is stored.',
        );

        $this->signOut();

        $this->withCookie(TrustedDevices::COOKIE, $this->plain($cookie))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        Notification::assertNotSentTo($user, EmailTwoFactorCode::class);
    }

    public function test_without_ticking_nothing_is_remembered(): void
    {
        $user = $this->emailUser();

        $this->assertNull($this->passTwoStep($user, trust: false));
        $this->assertSame(0, TrustedDevice::count());
    }

    public function test_a_wrong_password_is_still_wrong_on_a_trusted_device(): void
    {
        $user = $this->emailUser();
        $cookie = $this->passTwoStep($user, trust: true);
        $this->signOut();

        $this->withCookie(TrustedDevices::COOKIE, $this->plain($cookie))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_cookie_only_works_for_its_own_account_and_until_it_expires(): void
    {
        $user = $this->emailUser();
        $cookie = $this->plain($this->passTwoStep($user, trust: true));
        $this->signOut();

        $other = $this->emailUser();
        $this->withCookie(TrustedDevices::COOKIE, $cookie)
            ->post(route('login.store'), ['email' => $other->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->flushSession();

        $this->travel(TrustedDevices::DAYS + 1)->days();
        $this->withCookie(TrustedDevices::COOKIE, $cookie)
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_a_forged_token_is_refused(): void
    {
        $user = $this->emailUser();
        $cookie = $this->plain($this->passTwoStep($user, trust: true));
        $this->signOut();

        [$id] = explode('|', $cookie);

        $this->withCookie(TrustedDevices::COOKIE, $id.'|'.str_repeat('x', 64))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
    }

    public function test_settings_list_the_devices_and_can_remove_them(): void
    {
        $user = $this->emailUser();
        $cookie = $this->plain($this->passTwoStep($user, trust: true));
        $device = $user->trustedDevices()->firstOrFail();
        $user->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDays(5)]);

        $confirmed = $this->withSession(['auth.password_confirmed_at' => time()])
            ->withCookie(TrustedDevices::COOKIE, $cookie);

        $confirmed->get(route('security.edit'))->assertInertia(fn (Assert $page) => $page
            ->has('trustedDevices', 2)
            ->where('trustedDevices.1.isCurrent', true)
            ->missing('trustedDevices.0.token_hash'),
        );

        $confirmed->delete(route('security.trusted-devices.destroy', $device->id))->assertRedirect();
        $this->assertModelMissing($device);

        $confirmed->delete(route('security.trusted-devices.destroy-all'))->assertRedirect();
        $this->assertSame(0, $user->trustedDevices()->count());
    }

    public function test_another_accounts_device_cannot_be_removed(): void
    {
        $theirs = $this->emailUser()->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDay()]);

        $this->actingAs($this->emailUser())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.trusted-devices.destroy', $theirs->id))
            ->assertNotFound();

        $this->assertModelExists($theirs);
    }

    public function test_a_new_password_or_switching_two_step_off_forgets_every_device(): void
    {
        $user = $this->emailUser();
        $user->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDay()]);

        $user->update(['password' => 'new-password-123']);
        $this->assertSame(0, $user->trustedDevices()->count());

        $user->trustedDevices()->create(['token_hash' => str_repeat('b', 64), 'expires_at' => now()->addDay()]);
        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.two-factor-email.disable'));
        $this->assertSame(0, $user->trustedDevices()->count());
    }

    public function test_the_device_learns_which_sign_in_it_is_using(): void
    {
        $user = $this->emailUser();
        $cookie = $this->plain($this->passTwoStep($user, trust: true));

        $this->withCookie(TrustedDevices::COOKIE, $cookie)->get(route('dashboard'));

        $this->assertSame(
            TrustedDevices::sessionKey(session()->getId()),
            $user->trustedDevices()->value('session_key'),
        );
    }

    public function test_signing_one_device_out_ends_its_trust_and_only_its_own(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->emailUser();

        foreach (['phone-session-id-000000000000000000000', 'tablet-session-id-00000000000000000000'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $user->id,
                'ip_address' => '203.0.113.7',
                'user_agent' => 'Mozilla/5.0',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        $phone = $user->trustedDevices()->create([
            'token_hash' => str_repeat('a', 64),
            'session_key' => TrustedDevices::sessionKey('phone-session-id-000000000000000000000'),
            'expires_at' => now()->addDay(),
        ]);
        $tablet = $user->trustedDevices()->create([
            'token_hash' => str_repeat('b', 64),
            'session_key' => TrustedDevices::sessionKey('tablet-session-id-00000000000000000000'),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.sessions.destroy', TrustedDevices::sessionKey('phone-session-id-000000000000000000000')))
            ->assertRedirect();

        $this->assertModelMissing($phone);
        $this->assertModelExists($tablet);
    }

    private function plain(?string $cookie): string
    {
        $this->assertNotNull($cookie);

        return (string) $cookie;
    }
}
