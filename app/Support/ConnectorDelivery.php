<?php

namespace App\Support;

use App\Jobs\DeliverConnectorEvent;
use App\Models\Connector;
use App\Models\Profile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;

/**
 * Tells a user's connected services that something happened on their card.
 *
 * Deliveries run after the visitor's response has been sent, so a slow or
 * broken webhook never holds up the person filling in the form, and no queue
 * worker is needed for them to go out.
 */
final class ConnectorDelivery
{
    /**
     * Send an event to every connector of the profile's owner that wants it.
     *
     * @param  array<string, mixed>  $data
     */
    public static function notify(Profile $profile, string $event, array $data): void
    {
        // Written for the owner, in their language, whoever triggered it.
        $locale = $profile->user?->preferredLocale() ?? Locales::siteDefault();
        $payload = Locales::using($locale, fn (): array => self::payload($profile, $event, $data));

        Connector::query()
            ->where('user_id', $profile->user_id)
            ->whereNotNull('connected_at')
            ->get()
            ->filter(fn (Connector $connector): bool => ConnectorCatalogue::isWebhook($connector->provider)
                && $connector->wants($event))
            ->each(fn (Connector $connector) => Bus::dispatchAfterResponse(
                new DeliverConnectorEvent($connector->id, $payload),
            ));
    }

    /**
     * Post one payload to one connector now, and record how it went.
     *
     * @param  array<string, mixed>  $payload
     * @return string|null Why it failed, or null when it was delivered.
     */
    public static function send(Connector $connector, array $payload): ?string
    {
        if (GoogleConnect::uses($connector)) {
            return self::record($connector, GoogleConnect::deliver($connector, $payload));
        }

        $url = $connector->webhookUrl();

        if ($url === null) {
            return self::line('This connector has no address to send to.');
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withUserAgent(config('app.name').' Connectors')
                ->post($url, self::body($connector->provider, $payload));

            $error = $response->successful()
                ? self::scriptError($connector->provider, $response)
                : self::line('The service answered with an error (HTTP :status).', ['status' => $response->status()]);
        } catch (ConnectionException) {
            $error = self::line('The service could not be reached.');
        }

        return self::record($connector, $error);
    }

    /**
     * Note how a delivery went on the connector, for the Connectors page.
     */
    private static function record(Connector $connector, ?string $error): ?string
    {
        $connector->forceFill($error === null
            ? ['last_delivered_at' => now(), 'last_error' => null]
            : ['last_error' => $error])->save();

        return $error;
    }

    /**
     * Our Apps Scripts always answer JSON with "ok". Google serves a 200 page
     * even when a script throws or is not shared publicly, so the status
     * code alone would call a broken script a success.
     */
    private static function scriptError(string $provider, Response $response): ?string
    {
        if (! ConnectorCatalogue::isAppsScript($provider)) {
            return null;
        }

        $result = json_decode($response->body(), true);

        if (! is_array($result)) {
            return self::line('Google did not run the script. Check it is deployed as a web app with access set to "Anyone", and that the address ends in /exec.');
        }

        if (($result['ok'] ?? false) !== true) {
            return self::line('The script ran but reported an error: :error', [
                'error' => is_string($result['error'] ?? null) ? $result['error'] : self::line('unknown error'),
            ]);
        }

        return null;
    }

    /**
     * A translated sentence. __() may hand back an array for a key that
     * names a group of lines; these are sentences, so fall back to the key.
     *
     * @param  array<string, mixed>  $replace
     */
    private static function line(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }

    /**
     * The event as every connector receives it, before per-service shaping.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function payload(Profile $profile, string $event, array $data): array
    {
        return [
            'event' => $event,
            'occurred_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $profile->name,
                'code' => $profile->code,
                'url' => $profile->publicUrl(),
            ],
            'data' => $data,
        ];
    }

    /**
     * The request body each service expects.
     *
     * Chat services get a readable sentence; automation tools and plain
     * webhooks get the structured payload, so they can map its fields.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function body(string $provider, array $payload): array
    {
        $title = self::title($payload);
        $text = self::text($payload);

        return match ($provider) {
            'slack', 'google_chat' => ['text' => "*{$title}*\n{$text}"],
            'discord' => ['content' => "**{$title}**\n{$text}"],
            'microsoft_teams' => [
                'type' => 'message',
                'attachments' => [[
                    'contentType' => 'application/vnd.microsoft.card.adaptive',
                    'content' => [
                        '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                        'type' => 'AdaptiveCard',
                        'version' => '1.4',
                        'body' => [
                            ['type' => 'TextBlock', 'text' => $title, 'weight' => 'Bolder', 'size' => 'Medium', 'wrap' => true],
                            ['type' => 'TextBlock', 'text' => $text, 'wrap' => true],
                        ],
                    ],
                ]],
            ],
            default => $payload,
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function title(array $payload): string
    {
        $name = $payload['profile']['name'];

        return match ($payload['event']) {
            'inquiry.received' => __('New enquiry for :name', ['name' => $name]),
            'appointment.booked' => __('New booking for :name', ['name' => $name]),
            'review.submitted' => __('New review for :name', ['name' => $name]),
            'order.received' => __('New order for :name', ['name' => $name]),
            default => __('Test message for :name', ['name' => $name]),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function text(array $payload): string
    {
        $data = $payload['data'];

        return match ($payload['event']) {
            'inquiry.received' => trim(implode("\n", array_filter([
                __('From: :name (:email)', ['name' => $data['name'], 'email' => $data['email']]),
                isset($data['phone']) && $data['phone'] !== '' ? __('Phone: :phone', ['phone' => $data['phone']]) : null,
                '“'.$data['message'].'”',
            ]))),
            'appointment.booked' => isset($data['service'])
                ? __(':name booked :service on :date at :time.', [
                    'name' => $data['name'] ?? __('A visitor'),
                    'service' => $data['service'],
                    'date' => $data['date'],
                    'time' => $data['time'],
                ])
                : __(':name booked :date at :time.', [
                    'name' => $data['name'] ?? __('A visitor'),
                    'date' => $data['date'],
                    'time' => $data['time'],
                ]),
            'review.submitted' => __(':author gave :rating/5: “:comment” It is waiting for your approval.', [
                'author' => $data['author'],
                'rating' => $data['rating'],
                'comment' => $data['comment'],
            ]),
            'order.received' => trim(implode("\n", array_filter([
                __(':name ordered :quantity × :item.', [
                    'name' => $data['name'],
                    'quantity' => $data['quantity'],
                    'item' => $data['item'],
                ]),
                isset($data['total']) ? __('Total: :amount', ['amount' => $data['total']]) : null,
                __('From: :name (:email)', ['name' => $data['name'], 'email' => $data['email']]),
                isset($data['phone']) && $data['phone'] !== '' ? __('Phone: :phone', ['phone' => $data['phone']]) : null,
                isset($data['note']) && $data['note'] !== '' ? '“'.$data['note'].'”' : null,
            ]))),
            default => __('Your card is connected. New enquiries, bookings, reviews and orders will arrive here.'),
        };
    }
}
