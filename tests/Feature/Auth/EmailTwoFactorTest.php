<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailTwoFactorCode;
use App\Support\EmailTwoFactorCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class EmailTwoFactorTest extends TestCase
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

    private function signIn(User $user): void
    {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
    }

    private function lastCode(User $user): string
    {
        $code = null;

        Notification::assertSentTo($user, EmailTwoFactorCode::class, function (EmailTwoFactorCode $sent) use (&$code) {
            $code = $sent->code;

            return true;
        });

        return (string) $code;
    }

    public function test_the_password_alone_no_longer_signs_in_and_a_code_is_mailed(): void
    {
        $user = $this->emailUser();

        $this->signIn($user);

        $this->assertGuest();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->lastCode($user));

        $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge')
            ->where('hasApp', false)
            ->where('hasEmail', true)
            ->where('emailSent', true)
            ->where('maskedEmail', fn (string $masked) => str_contains($masked, '***@') && ! str_contains($masked, $user->email)),
        );
    }

    public function test_the_mailed_code_signs_in_once(): void
    {
        $user = $this->emailUser();
        $this->signIn($user);
        $code = $this->lastCode($user);

        $this->post(route('two-factor.email.store'), ['email_code' => $code])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertFalse(app(EmailTwoFactorCodes::class)->verify($user, $code));
    }

    public function test_a_wrong_code_is_refused_and_five_wrong_guesses_burn_the_code(): void
    {
        $user = $this->emailUser();
        $this->signIn($user);
        $code = $this->lastCode($user);
        $wrong = $code === '123456' ? '654321' : '123456';

        $this->post(route('two-factor.email.store'), ['email_code' => $wrong])
            ->assertSessionHasErrors('email_code');
        $this->assertGuest();

        // Four more wrong guesses (the route also allows only five a minute).
        $codes = app(EmailTwoFactorCodes::class);
        for ($i = 0; $i < 4; $i++) {
            $this->assertFalse($codes->verify($user, $wrong));
        }

        $this->assertFalse($codes->verify($user, $code));
    }

    public function test_a_new_code_can_be_sent(): void
    {
        $user = $this->emailUser();
        $this->signIn($user);

        $this->post(route('two-factor.email.send'))->assertRedirect();

        Notification::assertSentToTimes($user, EmailTwoFactorCode::class, 2);
    }

    public function test_someone_with_only_an_app_cannot_use_email_codes(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->signIn($user);

        $this->post(route('two-factor.email.send'))->assertNotFound();
        $this->post(route('two-factor.email.store'), ['email_code' => '123456'])->assertNotFound();
        Notification::assertNothingSent();
    }

    public function test_with_both_the_app_is_asked_first_and_email_is_on_request(): void
    {
        $user = User::factory()->withTwoFactor()->create(['two_factor_email_enabled_at' => now()]);
        $this->signIn($user);

        Notification::assertNothingSent();
        $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page
            ->where('hasApp', true)
            ->where('hasEmail', true)
            ->where('emailSent', false),
        );

        $this->post(route('two-factor.email.send'));
        $this->post(route('two-factor.email.store'), ['email_code' => $this->lastCode($user)]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_without_a_password_step_there_is_nothing_to_check(): void
    {
        $this->post(route('two-factor.email.store'), ['email_code' => '123456'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_it_is_switched_on_and_off_in_security_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('security.two-factor-email.enable'))
            ->assertRedirect(route('password.confirm'));
        $this->assertNull($user->fresh()->two_factor_email_enabled_at);

        $confirmed = $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $confirmed->post(route('security.two-factor-email.enable'))->assertRedirect();
        $this->assertTrue($user->fresh()->hasEmailTwoFactor());

        $confirmed->get(route('security.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('emailTwoFactorEnabled', true)
            ->where('email', $user->email),
        );

        $confirmed->delete(route('security.two-factor-email.disable'))->assertRedirect();
        $this->assertFalse($user->fresh()->hasEmailTwoFactor());
    }

    /**
     * @return array<int, string>
     */
    private function recoveryCodes(User $user): array
    {
        return $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->getJson(route('two-factor.recovery-codes'))
            ->assertOk()
            ->json();
    }

    public function test_switching_email_codes_on_gives_recovery_codes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('security.two-factor-email.enable'));

        $this->assertCount(8, $this->recoveryCodes($user->fresh()));
    }

    public function test_a_recovery_code_signs_an_email_only_user_in_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('security.two-factor-email.enable'));
        $code = $this->recoveryCodes($user->fresh())[0];
        auth()->logout();
        $this->flushSession();

        $this->signIn($user);
        $this->get(route('two-factor.login'))->assertInertia(fn (Assert $page) => $page
            ->where('hasApp', false)
            ->where('hasRecovery', true),
        );

        $this->post(route('two-factor.login.store'), ['recovery_code' => $code]);

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($code, $user->fresh()->recoveryCodes());
    }

    public function test_the_app_coming_and_going_leaves_saved_codes_alone(): void
    {
        $user = User::factory()->create();
        $confirmed = $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
        $confirmed->post(route('security.two-factor-email.enable'));
        $saved = $user->fresh()->recoveryCodes();

        $confirmed->post(route('two-factor.enable'));
        $this->assertNotNull($user->fresh()->two_factor_secret);
        $this->assertSame($saved, $user->fresh()->recoveryCodes());

        $confirmed->delete(route('two-factor.disable'));
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertSame($saved, $user->fresh()->recoveryCodes());
    }

    public function test_the_codes_go_when_the_last_method_is_switched_off(): void
    {
        $withApp = User::factory()->withTwoFactor()->create(['two_factor_email_enabled_at' => now()]);
        $this->actingAs($withApp)->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.two-factor-email.disable'));
        $this->assertNotNull($withApp->fresh()->two_factor_recovery_codes);

        $emailOnly = User::factory()->create();
        $confirmed = $this->actingAs($emailOnly)->withSession(['auth.password_confirmed_at' => time()]);
        $confirmed->post(route('security.two-factor-email.enable'));
        $confirmed->delete(route('security.two-factor-email.disable'));
        $this->assertNull($emailOnly->fresh()->two_factor_recovery_codes);
    }
}
