<?php

namespace Tests\Feature\Owner;

use App\Models\Connector;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConnectorDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private const SLACK = 'https://hooks.slack.com/services/T000/B000/abcdefgh1234';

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

    private function connectSlack(User $user, array $events = ['inquiry.received', 'appointment.booked', 'review.submitted']): void
    {
        $this->actingAs($user)
            ->post('/my/connectors/slack', ['url' => self::SLACK, 'events' => $events])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }

    private function sendInquiry(): void
    {
        $this->post('/@layla/inquiry', [
            'name' => 'Rami Nassar',
            'email' => 'rami@example.com',
            'message' => 'Do you have time on Friday?',
        ])->assertRedirect();
    }

    public function test_the_page_lists_every_connector_and_the_events(): void
    {
        $this->actingAs($this->owner())
            ->get('/my/connectors')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('owner/connectors/index')
                ->has('events', 4)
                ->where('connectors.0.key', 'google_mail')
                ->where('connectors.0.available', true)
                ->where('connectors.0.setup', 'apps_script')
                ->where('connectors.0.script', fn ($script) => str_contains($script, 'function doPost'))
                ->where('connectors.0.isConnected', false));
    }

    private const SCRIPT = 'https://script.google.com/macros/s/AKfycbx123abc/exec';

    private function connectSheets(User $user): void
    {
        $this->actingAs($user)
            ->post('/my/connectors/google_sheets', ['url' => self::SCRIPT, 'events' => ['inquiry.received']])
            ->assertSessionHasNoErrors();
    }

    public function test_every_google_app_can_be_connected_through_apps_script(): void
    {
        $user = $this->owner();

        foreach (['google_mail', 'google_calendar', 'google_meet', 'google_sheets', 'google_docs', 'google_drive', 'google_contacts', 'google_tasks'] as $provider) {
            $this->actingAs($user)
                ->post("/my/connectors/{$provider}", ['url' => self::SCRIPT, 'events' => ['appointment.booked']])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(8, Connector::count());
    }

    public function test_an_apps_script_address_must_be_on_google(): void
    {
        $this->actingAs($this->owner())
            ->post('/my/connectors/google_sheets', ['url' => 'https://example.com/macros/s/x/exec', 'events' => ['inquiry.received']])
            ->assertSessionHasErrors('url');
    }

    public function test_a_script_that_answers_ok_is_a_delivery(): void
    {
        Http::fake(['script.google.com/*' => Http::response(['ok' => true])]);

        $this->connectSheets($this->owner());
        $this->sendInquiry();

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === self::SCRIPT
            && $request['event'] === 'inquiry.received'
            && $request['data']['name'] === 'Rami Nassar');

        $connector = Connector::firstOrFail();
        $this->assertNotNull($connector->last_delivered_at);
        $this->assertNull($connector->last_error);
    }

    public function test_a_script_error_is_reported_even_though_google_answers_200(): void
    {
        Http::fake(['script.google.com/*' => Http::response(['ok' => false, 'error' => 'Exception: You do not have permission'])]);

        $this->connectSheets($this->owner());
        $this->sendInquiry();

        $this->assertStringContainsString('You do not have permission', (string) Connector::firstOrFail()->last_error);
    }

    public function test_a_script_that_is_not_shared_publicly_is_reported(): void
    {
        // Google answers a sign-in page, with a 200, when access is not "Anyone".
        Http::fake(['script.google.com/*' => Http::response('<html>Sign in</html>', 200)]);

        $user = $this->owner();
        $this->connectSheets($user);

        $this->actingAs($user)->post('/my/connectors/google_sheets/test')->assertSessionHas('error');
        $this->assertStringContainsString('Anyone', (string) Connector::firstOrFail()->last_error);
    }

    public function test_google_chat_gets_a_message(): void
    {
        $chat = 'https://chat.googleapis.com/v1/spaces/AAA/messages?key=k&token=t';
        Http::fake(['chat.googleapis.com/*' => Http::response(['name' => 'spaces/AAA/messages/1'])]);

        $this->actingAs($this->owner())
            ->post('/my/connectors/google_chat', ['url' => $chat, 'events' => ['inquiry.received']])
            ->assertSessionHasNoErrors();

        $this->sendInquiry();

        Http::assertSent(fn (HttpRequest $request): bool => str_starts_with($request->url(), 'https://chat.googleapis.com/')
            && str_contains($request['text'], 'New enquiry for Layla Haddad'));
    }

    public function test_connecting_saves_the_address_encrypted_and_masked(): void
    {
        $user = $this->owner();
        $this->connectSlack($user);

        $connector = Connector::firstOrFail();

        $this->assertTrue($connector->isConnected());
        $this->assertSame(self::SLACK, $connector->webhookUrl());
        $this->assertStringNotContainsString('hooks.slack.com', (string) DB::table('connectors')->value('settings'));
        $this->assertSame('hooks.slack.com · …1234', $connector->account_label);

        // The full address never goes back to the browser.
        $this->actingAs($user)
            ->get('/my/connectors')
            ->assertDontSee('abcdefgh1234', false);
    }

    public function test_an_address_on_the_wrong_service_is_refused(): void
    {
        $user = $this->owner();

        $this->actingAs($user)
            ->post('/my/connectors/slack', ['url' => 'https://evil.example.com/hook', 'events' => ['inquiry.received']])
            ->assertSessionHasErrors('url');

        $this->actingAs($user)
            ->post('/my/connectors/slack', ['url' => 'http://hooks.slack.com/services/x', 'events' => ['inquiry.received']])
            ->assertSessionHasErrors('url');

        $this->assertSame(0, Connector::count());
    }

    public function test_a_plain_webhook_cannot_point_at_a_private_network(): void
    {
        $user = $this->owner();

        foreach (['https://localhost/hook', 'https://127.0.0.1/hook', 'https://10.0.0.5/hook', 'https://192.168.1.10/hook', 'https://intranet/hook'] as $url) {
            $this->actingAs($user)
                ->post('/my/connectors/webhook', ['url' => $url, 'events' => ['inquiry.received']])
                ->assertSessionHasErrors('url');
        }

        $this->actingAs($user)
            ->post('/my/connectors/webhook', ['url' => 'https://example.com/hooks/tawasul', 'events' => ['inquiry.received']])
            ->assertSessionHasNoErrors();
    }

    public function test_at_least_one_event_is_needed(): void
    {
        $this->actingAs($this->owner())
            ->post('/my/connectors/slack', ['url' => self::SLACK, 'events' => []])
            ->assertSessionHasErrors('events');
    }

    public function test_a_new_enquiry_is_posted_to_slack(): void
    {
        Http::fake(['hooks.slack.com/*' => Http::response('ok')]);

        $this->connectSlack($this->owner());
        $this->sendInquiry();

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === self::SLACK
            && str_contains($request['text'], 'New enquiry for Layla Haddad')
            && str_contains($request['text'], 'Rami Nassar'));

        $this->assertNotNull(Connector::firstOrFail()->last_delivered_at);
    }

    public function test_a_plain_webhook_receives_the_structured_payload(): void
    {
        Http::fake(['example.com/*' => Http::response(['ok' => true])]);

        $this->actingAs($this->owner())
            ->post('/my/connectors/webhook', ['url' => 'https://example.com/hooks/tawasul', 'events' => ['inquiry.received']]);

        $this->sendInquiry();

        Http::assertSent(fn (HttpRequest $request): bool => $request['event'] === 'inquiry.received'
            && $request['profile']['name'] === 'Layla Haddad'
            && $request['data']['email'] === 'rami@example.com');
    }

    public function test_a_switched_off_event_is_not_sent(): void
    {
        Http::fake();

        $user = $this->owner();
        $this->connectSlack($user);

        $this->actingAs($user)
            ->patch('/my/connectors/slack', ['events' => ['review.submitted']])
            ->assertSessionHasNoErrors();

        $this->sendInquiry();

        Http::assertNothingSent();
    }

    public function test_a_failed_delivery_is_recorded_and_shown(): void
    {
        Http::fake(['hooks.slack.com/*' => Http::response('no_service', 404)]);

        $user = $this->owner();
        $this->connectSlack($user);
        $this->sendInquiry();

        $this->assertStringContainsString('404', (string) Connector::firstOrFail()->last_error);

        $this->actingAs($user)
            ->get('/my/connectors')
            ->assertInertia(fn ($page) => $page->where('connectors', fn ($connectors) => str_contains((string) collect($connectors)->firstWhere('key', 'slack')['lastError'], '404')));
    }

    public function test_a_test_message_reports_success_and_failure(): void
    {
        $user = $this->owner();
        $this->connectSlack($user);

        Http::fake(['hooks.slack.com/*' => Http::sequence()
            ->push('ok')
            ->push('nope', 500)]);

        $this->actingAs($user)->post('/my/connectors/slack/test')->assertSessionHas('status');
        $this->actingAs($user)->post('/my/connectors/slack/test')->assertSessionHas('error');
    }

    public function test_someone_elses_event_is_not_sent_to_your_tools(): void
    {
        Http::fake();

        $this->connectSlack(User::factory()->create());
        $this->owner();
        $this->sendInquiry();

        Http::assertNothingSent();
    }

    public function test_disconnecting_stops_delivery(): void
    {
        Http::fake();

        $user = $this->owner();
        $this->connectSlack($user);

        $this->actingAs($user)->delete('/my/connectors/slack')->assertSessionHas('status');
        $this->sendInquiry();

        $this->assertSame(0, Connector::count());
        Http::assertNothingSent();
    }

    public function test_opening_enquiries_marks_them_read(): void
    {
        $user = $this->owner();
        $this->sendInquiry();

        $this->actingAs($user)
            ->get('/my/inquiries')
            ->assertInertia(fn ($page) => $page->where('inquiries.0.isUnread', true));

        $this->actingAs($user)
            ->get('/my/inquiries')
            ->assertInertia(fn ($page) => $page
                ->where('inquiries.0.isUnread', false)
                ->where('navCounts.inquiries', 0));
    }
}
