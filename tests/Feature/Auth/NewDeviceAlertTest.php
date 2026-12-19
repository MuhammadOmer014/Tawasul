<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\NewDeviceSignIn;
use App\Support\KnownDevices;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class NewDeviceAlertTest extends TestCase
{
    use RefreshDatabase;

    private const WINDOWS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->withoutDefer();
    }

    /**
     * Sign in with the password, optionally from a browser that already holds
     * a device cookie, then sign out again.
     *
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function signIn(User $user, ?string $deviceCookie = null): TestResponse
    {
        $request = $this->withHeader('User-Agent', self::WINDOWS_CHROME);

        if ($deviceCookie !== null) {
            $request = $request->withCookie(KnownDevices::COOKIE, $deviceCookie);
        }

        $response = $request->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->flushSession();
        $this->flushHeaders();
        $this->defaultCookies = [];

        return $response;
    }

    /**
     * @param  TestResponse<\Symfony\Component\HttpFoundation\Response>  $response
     */
    private function deviceCookie(TestResponse $response): string
    {
        $cookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === KnownDevices::COOKIE);

        $this->assertNotNull($cookie);

        return CookieValuePrefix::remove(decrypt($cookie->getValue(), false));
    }

    public function test_the_first_browser_is_noted_quietly(): void
    {
        $user = User::factory()->create();

        $this->deviceCookie($this->signIn($user));

        $this->assertSame(1, $user->knownDevices()->count());
        Notification::assertNothingSent();
    }

    public function test_the_same_browser_again_sends_nothing(): void
    {
        $user = User::factory()->create();
        $cookie = $this->deviceCookie($this->signIn($user));

        $this->signIn($user, $cookie);

        $this->assertSame(1, $user->knownDevices()->count());
        Notification::assertNothingSent();
    }

    public function test_a_new_browser_is_emailed_to_the_owner(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);

        $this->signIn($user);

        $this->assertSame(2, $user->knownDevices()->count());
        Notification::assertSentTo($user, NewDeviceSignIn::class, function (NewDeviceSignIn $alert) use ($user) {
            $mail = $alert->toMail($user);

            return $alert->device === 'Chrome on Windows'
                && $alert->ipAddress === '127.0.0.1'
                && $mail->actionUrl === route('security.edit');
        });
    }

    public function test_the_device_id_is_stored_only_as_a_hash(): void
    {
        $user = User::factory()->create();
        $cookie = $this->deviceCookie($this->signIn($user));

        $this->assertSame(hash('sha256', $cookie), $user->knownDevices()->value('device_hash'));
    }

    public function test_one_browser_shared_by_two_accounts_is_new_to_each(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->signIn($second);
        $cookie = $this->deviceCookie($this->signIn($first));

        $this->signIn($second, $cookie);

        Notification::assertSentTo($second, NewDeviceSignIn::class);
        Notification::assertNotSentTo($first, NewDeviceSignIn::class);
    }

    public function test_alerts_are_capped_at_five_an_hour(): void
    {
        $user = User::factory()->create();
        $this->signIn($user);

        // A minute apart: the login form itself allows five tries a minute.
        for ($i = 0; $i < 7; $i++) {
            $this->travel(61)->seconds();
            $this->signIn($user);
        }

        Notification::assertSentToTimes($user, NewDeviceSignIn::class, 5);
    }

    public function test_a_wrong_password_records_nothing(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);

        $this->assertSame(0, $user->knownDevices()->count());
    }
}
