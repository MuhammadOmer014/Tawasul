<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Support\UserAgents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SecuritySessionsTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

    private const WINDOWS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    private function signedIn(User $user, string $id, string $agent, int $minutesAgo = 5): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '203.0.113.7',
            'user_agent' => $agent,
            'payload' => '',
            'last_activity' => now()->subMinutes($minutesAgo)->getTimestamp(),
        ]);
    }

    private function key(string $id): string
    {
        return hash_hmac('sha256', $id, (string) config('app.key'));
    }

    public function test_the_page_lists_signed_in_devices_without_their_session_ids(): void
    {
        $user = User::factory()->create();
        $this->signedIn($user, 'phone-session-id-0000000000000000000000', self::IPHONE);
        $this->signedIn(User::factory()->create(), 'someone-else-0000000000000000000000000', self::WINDOWS_CHROME);

        $response = $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('settings/security')
            ->has('sessions', 1)
            ->where('sessions.0.browser', 'Safari')
            ->where('sessions.0.platform', 'iPhone')
            ->where('sessions.0.device', 'phone')
            ->where('sessions.0.key', $this->key('phone-session-id-0000000000000000000000'))
            ->where('sessions.0.current', false));

        $this->assertStringNotContainsString('phone-session-id', $response->getContent());
    }

    public function test_one_device_can_be_signed_out(): void
    {
        $user = User::factory()->create();
        $token = $user->getRememberToken();
        $this->signedIn($user, 'phone-session-id-0000000000000000000000', self::IPHONE);
        $this->signedIn($user, 'laptop-session-id-000000000000000000000', self::WINDOWS_CHROME);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.sessions.destroy', $this->key('phone-session-id-0000000000000000000000')))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'phone-session-id-0000000000000000000000']);
        $this->assertDatabaseHas('sessions', ['id' => 'laptop-session-id-000000000000000000000']);
        // "Remember me" on the signed-out phone no longer works.
        $this->assertNotSame($token, $user->fresh()->getRememberToken());
    }

    public function test_another_accounts_device_cannot_be_signed_out(): void
    {
        $user = User::factory()->create();
        $this->signedIn(User::factory()->create(), 'someone-else-0000000000000000000000000', self::IPHONE);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.sessions.destroy', $this->key('someone-else-0000000000000000000000000')))
            ->assertNotFound();

        $this->assertDatabaseHas('sessions', ['id' => 'someone-else-0000000000000000000000000']);
    }

    public function test_all_other_devices_can_be_signed_out(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->signedIn($user, 'phone-session-id-0000000000000000000000', self::IPHONE);
        $this->signedIn($user, 'laptop-session-id-000000000000000000000', self::WINDOWS_CHROME);
        $this->signedIn($other, 'someone-else-0000000000000000000000000', self::IPHONE);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete(route('security.sessions.destroy-others'))
            ->assertRedirect();

        // Only the device doing this stays signed in.
        $this->assertDatabaseMissing('sessions', ['id' => 'phone-session-id-0000000000000000000000']);
        $this->assertDatabaseMissing('sessions', ['id' => 'laptop-session-id-000000000000000000000']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else-0000000000000000000000000']);
    }

    public function test_signing_devices_out_needs_a_confirmed_password(): void
    {
        $user = User::factory()->create();
        $this->signedIn($user, 'phone-session-id-0000000000000000000000', self::IPHONE);

        $this->actingAs($user)
            ->delete(route('security.sessions.destroy-others'))
            ->assertRedirect(route('password.confirm'));

        $this->assertDatabaseHas('sessions', ['id' => 'phone-session-id-0000000000000000000000']);
    }

    public function test_changing_the_password_is_dated(): void
    {
        Date::setTestNow('2026-07-17 10:00:00');
        $user = User::factory()->create();
        $this->assertNull($user->password_changed_at);

        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-Password-123',
            'password_confirmation' => 'new-Password-123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-07-17 10:00:00', $user->fresh()->password_changed_at?->toDateTimeString());
        Date::setTestNow();
    }

    public function test_user_agents_are_named(): void
    {
        $this->assertSame(['browser' => 'Chrome', 'platform' => 'Windows', 'device' => 'desktop'], UserAgents::describe(self::WINDOWS_CHROME));
        $this->assertSame('Edge', UserAgents::describe(self::WINDOWS_CHROME.' Edg/131.0.0.0')['browser']);
        $this->assertSame(['browser' => null, 'platform' => null, 'device' => 'desktop'], UserAgents::describe(null));
    }
}
