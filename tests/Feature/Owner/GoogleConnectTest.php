<?php

namespace Tests\Feature\Owner;

use App\Models\Connector;
use App\Models\Profile;
use App\Models\User;
use App\Support\ConnectorDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/**
 * Connecting Google apps through the "Sign in with Google" popup, and
 * delivering to them through Google's APIs.
 */
class GoogleConnectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'client-secret',
        ]);
    }

    private function owner(): User
    {
        $user = User::factory()->create(['username' => 'layla']);

        $profile = $user->profiles()->create([
            'code' => Profile::generateCode(),
            'type' => 'personal',
            'name' => 'Layla Haddad',
        ]);

        $user->forceFill(['current_profile_id' => $profile->id])->save();

        return $user;
    }

    /**
     * Google sends the user back having approved these scopes.
     *
     * @param  array<int, string>  $scopes
     */
    private function googleReturns(array $scopes, ?string $refreshToken = 'refresh-1'): void
    {
        $account = (new GoogleUser)
            ->setRaw(['email_verified' => true])
            ->map(['id' => 'g-1', 'email' => 'layla@gmail.com', 'name' => 'Layla'])
            ->setToken('access-1')
            ->setRefreshToken($refreshToken)
            ->setExpiresIn(3599)
            ->setApprovedScopes($scopes);

        $driver = Mockery::mock(GoogleProvider::class);
        $driver->shouldReceive('user')->andReturn($account);

        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }

    /**
     * A connector as the popup leaves it.
     *
     * @param  array<string, mixed>  $settings
     */
    private function connected(User $user, string $provider, array $settings = [], array $extra = []): Connector
    {
        return Connector::create([
            'user_id' => $user->id,
            'provider' => $provider,
            'settings' => ['via' => 'google', 'email' => 'layla@gmail.com', ...$settings],
            'events' => ['inquiry.received', 'appointment.booked', 'review.submitted'],
            'access_token' => 'access-1',
            'refresh_token' => 'refresh-1',
            'expires_at' => now()->addHour(),
            'account_label' => 'Google · layla@gmail.com',
            'connected_at' => now(),
            ...$extra,
        ]);
    }

    public function test_sign_in_and_sign_up_pages_offer_google_when_it_is_configured(): void
    {
        foreach (['/login' => 'auth/login', '/register' => 'auth/register'] as $url => $component) {
            $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
                ->component($component)
                ->where('socialProviders', fn ($providers) => collect($providers)->contains('key', 'google')));
        }
    }

    public function test_google_apps_offer_sign_in_only_when_the_site_has_a_google_client(): void
    {
        $user = $this->owner();

        $this->actingAs($user)->get('/my/connectors')
            ->assertInertia(fn ($page) => $page
                ->where('connectors.0.key', 'google_mail')
                ->where('connectors.0.google', true)
                ->where('connectors.0.googleAccess', fn ($text) => str_contains($text, 'cannot read your inbox')));

        config(['services.google.client_id' => null]);

        $this->actingAs($user)->get('/my/connectors')
            ->assertInertia(fn ($page) => $page->where('connectors.0.google', false));
    }

    public function test_the_popup_goes_to_google_asking_for_one_narrow_scope_and_lasting_access(): void
    {
        $response = $this->actingAs($this->owner())
            ->get('/my/connectors/google/google_mail?events[]=inquiry.received&events[]=bogus');

        $location = $response->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString(urlencode('https://www.googleapis.com/auth/gmail.send'), $location);
        $this->assertStringContainsString('access_type=offline', $location);
        $this->assertStringContainsString('prompt=consent', $location);
        $this->assertStringContainsString(urlencode('/my/connectors/google/callback'), $location);

        // Only real events survive the trip.
        $response->assertSessionHas('connectors.google', [
            'provider' => 'google_mail',
            'events' => ['inquiry.received'],
            'popup' => false,
        ]);
    }

    public function test_a_popup_cut_off_from_its_tab_still_reports_and_closes(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->get('/my/connectors/google/google_mail?popup=1')
            ->assertSessionHas('connectors.google.popup', true);

        $this->googleReturns(['openid', 'https://www.googleapis.com/auth/gmail.send']);

        // Google's pages can drop window.opener, so the page also reports
        // through a BroadcastChannel instead of loading Connectors inside
        // the popup.
        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'events' => ['inquiry.received'], 'popup' => true]])
            ->get('/my/connectors/google/callback?code=abc&state=xyz')
            ->assertOk()
            ->assertSee('var popup = true;', false)
            ->assertSee("new BroadcastChannel('tawasul:google')", false);

        // Without a popup the whole tab went to Google, so it carries on.
        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'events' => ['inquiry.received']]])
            ->get('/my/connectors/google/callback?code=abc&state=xyz')
            ->assertSee('var popup = false;', false);
    }

    public function test_a_popup_leaves_no_message_behind_for_the_next_page(): void
    {
        $user = $this->owner();

        // Google refusing in the popup is reported to the tab that opened
        // it; it must not wait in the session to pop up on the public profile.
        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'popup' => true]])
            ->get('/my/connectors/google/callback?error=access_denied')
            ->assertOk()
            ->assertSessionMissing('error');

        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail']])
            ->get('/my/connectors/google/callback?error=access_denied')
            ->assertSessionHas('error');
    }

    public function test_only_google_apps_can_use_the_popup(): void
    {
        $this->actingAs($this->owner())->get('/my/connectors/google/slack')->assertNotFound();
    }

    public function test_without_a_google_client_the_popup_explains_instead_of_failing(): void
    {
        config(['services.google.client_id' => null]);

        $this->actingAs($this->owner())
            ->get('/my/connectors/google/google_mail')
            ->assertRedirect('/my/connectors')
            ->assertSessionHas('error');
    }

    public function test_coming_back_from_google_connects_the_app_and_tells_the_opener(): void
    {
        $user = $this->owner();
        $this->googleReturns(['openid', 'https://www.googleapis.com/auth/gmail.send']);

        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'events' => ['inquiry.received']]])
            ->get('/my/connectors/google/callback?code=abc&state=xyz')
            ->assertOk()
            ->assertSee('opener.postMessage', false)
            ->assertSee('Gmail connected.');

        $connector = Connector::where('user_id', $user->id)->sole();

        $this->assertSame('google_mail', $connector->provider);
        $this->assertSame(['inquiry.received'], $connector->events);
        $this->assertSame('google', $connector->settings['via']);
        $this->assertSame('layla@gmail.com', $connector->settings['email']);
        $this->assertSame('refresh-1', $connector->refresh_token);
        $this->assertSame('Google · layla@gmail.com', $connector->account_label);
        $this->assertTrue($connector->isConnected());

        // Tokens never reach the page.
        $this->actingAs($user)->get('/my/connectors')
            ->assertDontSee('refresh-1')
            ->assertDontSee('access-1')
            ->assertInertia(fn ($page) => $page->where('connectors.0.connectedVia', 'google'));
    }

    public function test_an_unticked_permission_connects_nothing(): void
    {
        $user = $this->owner();
        $this->googleReturns(['openid', 'email']);

        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'events' => ['inquiry.received']]])
            ->get('/my/connectors/google/callback?code=abc')
            ->assertOk()
            ->assertSee('did not grant access to Gmail');

        $this->assertDatabaseCount('connectors', 0);
    }

    public function test_a_cancelled_consent_connects_nothing(): void
    {
        $this->actingAs($this->owner())
            ->withSession(['connectors.google' => ['provider' => 'google_mail', 'events' => []]])
            ->get('/my/connectors/google/callback?error=access_denied')
            ->assertOk()
            ->assertSee('cancelled');

        $this->assertDatabaseCount('connectors', 0);
    }

    public function test_sheets_gets_its_own_spreadsheet_with_a_header_row(): void
    {
        $user = $this->owner();
        $this->googleReturns(['https://www.googleapis.com/auth/drive.file']);

        Http::fake([
            'sheets.googleapis.com/v4/spreadsheets' => Http::response(['spreadsheetId' => 'sheet-1', 'spreadsheetUrl' => 'https://docs.google.com/spreadsheets/d/sheet-1']),
            'sheets.googleapis.com/v4/spreadsheets/sheet-1/*' => Http::response(['updates' => []]),
        ]);

        $this->actingAs($user)
            ->withSession(['connectors.google' => ['provider' => 'google_sheets', 'events' => ['inquiry.received']]])
            ->get('/my/connectors/google/callback?code=abc')
            ->assertSee('Google Sheets connected.');

        $connector = Connector::sole();
        $this->assertSame('sheet-1', $connector->settings['spreadsheet_id']);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'sheet-1/values')
            && $request['values'][0][0] === 'Received'
            && $request->hasHeader('Authorization', 'Bearer access-1'));
    }

    public function test_an_enquiry_is_emailed_through_gmail_with_reply_to_the_visitor(): void
    {
        $user = $this->owner();
        $this->connected($user, 'google_mail');

        Http::fake(['gmail.googleapis.com/*' => Http::response(['id' => 'm-1'])]);

        $this->post('/@layla/inquiry', [
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'message' => 'Do you have time on Friday?',
        ])->assertRedirect();

        Http::assertSent(function (HttpRequest $request) {
            if (! str_contains($request->url(), 'gmail.googleapis.com/gmail/v1/users/me/messages/send')) {
                return false;
            }

            $mail = base64_decode(strtr($request['raw'], '-_', '+/'));

            return str_contains($mail, 'To: layla@gmail.com')
                && str_contains($mail, 'Reply-To: rami@example.com')
                && str_contains($mail, '=?UTF-8?B?'.base64_encode('New enquiry for Layla Haddad from Rami Nassar').'?=');
        });

        $this->assertNotNull(Connector::sole()->last_delivered_at);
    }

    public function test_a_booking_becomes_a_meet_event_in_the_calendars_own_time_zone(): void
    {
        $user = $this->owner();
        $connector = $this->connected($user, 'google_meet', ['timezone' => 'Asia/Dubai']);

        Http::fake(['www.googleapis.com/calendar/*' => Http::response(['id' => 'e-1', 'hangoutLink' => 'https://meet.google.com/abc'])]);

        $error = ConnectorDelivery::send($connector, [
            'event' => 'appointment.booked',
            'occurred_at' => now()->toIso8601String(),
            'profile' => ['name' => 'Layla Haddad', 'code' => 'X', 'url' => 'https://example.com/P/X'],
            'data' => [
                'name' => 'Rami', 'email' => 'rami@example.com', 'phone' => null,
                'date' => 'Friday, December 11, 2026', 'time' => '10:30 AM',
                'starts_at_local' => '2026-12-11T10:30:00', 'duration_minutes' => 30,
            ],
        ]);

        $this->assertNull($error);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'conferenceDataVersion=1')
            && str_contains($request->url(), 'sendUpdates=all')
            && $request['start'] === ['dateTime' => '2026-12-11T10:30:00', 'timeZone' => 'Asia/Dubai']
            && $request['end']['dateTime'] === '2026-12-11T11:00:00'
            && $request['attendees'] === [['email' => 'rami@example.com']]
            && $request['conferenceData']['createRequest']['conferenceSolutionKey']['type'] === 'hangoutsMeet');
    }

    public function test_an_expired_token_is_renewed_before_sending(): void
    {
        $user = $this->owner();
        $connector = $this->connected($user, 'google_tasks', extra: ['expires_at' => now()->subMinute()]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-2', 'expires_in' => 3599]),
            'tasks.googleapis.com/*' => Http::response(['id' => 't-1']),
        ]);

        $this->actingAs($user)->post('/my/connectors/google_tasks/test')->assertSessionHas('status');

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['grant_type'] === 'refresh_token'
            && $request['refresh_token'] === 'refresh-1');
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'tasks/v1/lists/@default/tasks')
            && $request->hasHeader('Authorization', 'Bearer access-2'));

        $this->assertSame('access-2', $connector->fresh()->access_token);
    }

    public function test_access_removed_in_the_google_account_is_reported_clearly(): void
    {
        $user = $this->owner();
        $this->connected($user, 'google_tasks', extra: ['expires_at' => now()->subMinute()]);

        Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->actingAs($user)
            ->post('/my/connectors/google_tasks/test')
            ->assertSessionHas('error', fn ($error) => str_contains($error, 'Reconnect'));
    }

    public function test_googles_own_error_is_shown(): void
    {
        $user = $this->owner();
        $this->connected($user, 'google_contacts');

        Http::fake(['people.googleapis.com/*' => Http::response(['error' => ['message' => 'People API has not been used in project 1']], 403)]);

        $this->actingAs($user)
            ->post('/my/connectors/google_contacts/test')
            ->assertSessionHas('error', 'Google said: People API has not been used in project 1');

        $this->assertStringContainsString('People API', (string) Connector::sole()->last_error);
    }

    public function test_disconnecting_revokes_the_grant_at_google(): void
    {
        $user = $this->owner();
        $this->connected($user, 'google_mail');

        Http::fake(['oauth2.googleapis.com/revoke' => Http::response()]);

        $this->actingAs($user)->delete('/my/connectors/google_mail')->assertSessionHas('status');

        Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://oauth2.googleapis.com/revoke'
            && $request['token'] === 'refresh-1');
        $this->assertDatabaseCount('connectors', 0);
    }
}
