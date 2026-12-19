<?php

namespace App\Support;

use App\Models\Connector;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Google apps connected with "Sign in with Google" instead of a script.
 *
 * The user approves a consent popup once; we keep the refresh token
 * (encrypted, on the Connector) and call Google's APIs ourselves for each
 * event, doing what the matching Apps Script in resources/connectors/google
 * does. Each app asks only for the narrowest scope that covers it: Sheets,
 * Docs and Drive use drive.file, which reaches only files this app created.
 *
 * Needs GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET (the same OAuth client as
 * Google sign-in), with this app's callback URL added to the client.
 */
final class GoogleConnect
{
    /**
     * The scope each Google connector needs, and what the consent popup
     * will ask for, in words.
     *
     * @var array<string, array{scope: string, access: string}>
     */
    private const APPS = [
        'google_mail' => [
            'scope' => 'https://www.googleapis.com/auth/gmail.send',
            'access' => 'Send email from your Gmail, to you. We cannot read your inbox.',
        ],
        'google_calendar' => [
            'scope' => 'https://www.googleapis.com/auth/calendar.events',
            'access' => 'Add events to your Google Calendar.',
        ],
        'google_meet' => [
            'scope' => 'https://www.googleapis.com/auth/calendar.events',
            'access' => 'Add events with a Meet link to your Google Calendar.',
        ],
        'google_sheets' => [
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'access' => 'Create one "Tawasul activity" spreadsheet and add rows to it. We cannot see your other files.',
        ],
        'google_docs' => [
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'access' => 'Create one "Tawasul activity" document and write to it. We cannot see your other files.',
        ],
        'google_drive' => [
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'access' => 'Create a "Tawasul" folder and save files in it. We cannot see your other files.',
        ],
        'google_contacts' => [
            'scope' => 'https://www.googleapis.com/auth/contacts',
            'access' => 'Add the people who contact you to Google Contacts.',
        ],
        'google_tasks' => [
            'scope' => 'https://www.googleapis.com/auth/tasks',
            'access' => 'Add to-dos to your Google Tasks.',
        ],
    ];

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    /**
     * Whether this install has a Google OAuth client to sign in with.
     */
    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /**
     * Whether the connector can be connected by signing in with Google.
     */
    public static function supports(string $provider): bool
    {
        return isset(self::APPS[$provider]);
    }

    /**
     * Supported, and possible on this install right now.
     */
    public static function available(string $provider): bool
    {
        return self::supports($provider) && self::isConfigured();
    }

    /**
     * The scope the consent popup asks for.
     */
    public static function scope(string $provider): string
    {
        return self::APPS[$provider]['scope'];
    }

    /**
     * What the user is allowing, in plain words.
     */
    public static function access(string $provider): ?string
    {
        $access = self::APPS[$provider]['access'] ?? null;

        return $access === null ? null : self::t($access);
    }

    /**
     * Whether the connector was connected by signing in with Google.
     */
    public static function uses(Connector $connector): bool
    {
        return ($connector->settings['via'] ?? null) === 'google';
    }

    /**
     * Anything an app needs before its first event: the spreadsheet,
     * document or folder to write into, or the calendar's time zone.
     *
     * @return array<string, mixed> Settings to keep on the connector.
     *
     * @throws RuntimeException With a sentence to show when Google refuses.
     */
    public static function prepare(string $provider, string $token): array
    {
        $google = self::client($token);

        return match ($provider) {
            'google_calendar', 'google_meet' => [
                'timezone' => self::check($google->get(
                    'https://www.googleapis.com/calendar/v3/calendars/primary/events',
                    ['maxResults' => 1],
                ))['timeZone'] ?? config('app.timezone'),
            ],
            'google_sheets' => self::createSheet($google),
            'google_docs' => [
                'document_id' => self::check($google->post(
                    'https://docs.googleapis.com/v1/documents',
                    ['title' => self::t('Tawasul activity')],
                ))['documentId'],
            ],
            'google_drive' => [
                'folder_id' => self::check($google->post(
                    'https://www.googleapis.com/drive/v3/files',
                    ['name' => 'Tawasul', 'mimeType' => 'application/vnd.google-apps.folder'],
                ))['id'],
            ],
            default => [],
        };
    }

    /**
     * Deliver one event to the connector's Google app.
     *
     * @param  array<string, mixed>  $payload
     * @return string|null Why it failed, or null when it was delivered.
     */
    public static function deliver(Connector $connector, array $payload): ?string
    {
        try {
            $token = self::token($connector);

            $response = self::call($connector->provider, self::client($token), $connector, $payload);

            if ($response?->status() === 401) {
                // Revoked early or clock skew: one fresh token, one retry.
                $token = self::token($connector, force: true);
                $response = self::call($connector->provider, self::client($token), $connector, $payload);
            }

            if ($response !== null) {
                self::check($response);
            }

            return null;
        } catch (RuntimeException $error) {
            return $error->getMessage();
        } catch (ConnectionException) {
            return self::t('Google could not be reached. Try again in a moment.');
        }
    }

    /**
     * Tell Google to forget the grant, so disconnecting really disconnects.
     */
    public static function revoke(Connector $connector): void
    {
        $token = $connector->refresh_token ?? $connector->access_token;

        if ($token === null) {
            return;
        }

        try {
            Http::asForm()->timeout(5)->post(self::REVOKE_URL, ['token' => $token]);
        } catch (ConnectionException) {
            // Nothing to do: the tokens are deleted with the connector anyway.
        }
    }

    /**
     * The request for one event, or null when this app has nothing to do
     * for it (a calendar ignores enquiries).
     *
     * @param  array<string, mixed>  $payload
     */
    private static function call(string $provider, PendingRequest $google, Connector $connector, array $payload): ?Response
    {
        $event = $payload['event'];
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];
        $settings = $connector->settings ?? [];
        $profile = $payload['profile']['name'] ?? self::t('your card');

        return match ($provider) {
            'google_mail' => $google->post(
                'https://gmail.googleapis.com/gmail/v1/users/me/messages/send',
                ['raw' => self::mail($settings['email'] ?? 'me', $payload)],
            ),
            'google_calendar', 'google_meet' => match ($event) {
                'appointment.booked' => self::calendarEvent($google, $provider, $settings, $payload),
                // A test has no booking to add, so it proves access instead.
                'connector.test' => $google->get(
                    'https://www.googleapis.com/calendar/v3/calendars/primary/events',
                    ['maxResults' => 1],
                ),
                default => null,
            },
            'google_sheets' => $google->post(
                'https://sheets.googleapis.com/v4/spreadsheets/'.($settings['spreadsheet_id'] ?? '').'/values/'.rawurlencode('Tawasul!A1').':append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS',
                ['values' => [self::row($payload, (string) ($settings['timezone'] ?? config('app.timezone')))]],
            ),
            'google_docs' => self::docAppend($google, (string) ($settings['document_id'] ?? ''), $payload),
            'google_drive' => self::driveFile($google, (string) ($settings['folder_id'] ?? ''), $payload),
            'google_contacts' => match (true) {
                $event === 'connector.test' => $google->get(
                    'https://people.googleapis.com/v1/people/me/connections',
                    ['personFields' => 'names', 'pageSize' => 1],
                ),
                in_array($event, ['inquiry.received', 'appointment.booked'], true) && filled($d['email'] ?? null) => $google->post(
                    'https://people.googleapis.com/v1/people:createContact',
                    array_filter([
                        'names' => [['unstructuredName' => $d['name'] ?? $d['email']]],
                        'emailAddresses' => [['value' => $d['email']]],
                        'phoneNumbers' => filled($d['phone'] ?? null) ? [['value' => $d['phone']]] : null,
                        'biographies' => [['value' => ($event === 'appointment.booked'
                            ? self::t('Booked :date :time', ['date' => $d['date'] ?? '', 'time' => $d['time'] ?? ''])
                            : self::t('Sent an enquiry')).' '.self::t('on :name\'s Tawasul card.', ['name' => $profile])]],
                    ]),
                ),
                default => null,
            },
            'google_tasks' => $google->post(
                'https://tasks.googleapis.com/tasks/v1/lists/@default/tasks',
                self::task($payload),
            ),
            default => throw new RuntimeException(self::t('This tool does not connect through Google.')),
        };
    }

    /**
     * A fresh access token, refreshing it when it is about to run out.
     */
    private static function token(Connector $connector, bool $force = false): string
    {
        $fresh = $connector->access_token !== null
            && $connector->expires_at !== null
            && $connector->expires_at->isAfter(now()->addMinute());

        if ($fresh && ! $force) {
            return (string) $connector->access_token;
        }

        if ($connector->refresh_token === null) {
            throw new RuntimeException(self::t('Google access has expired. Reconnect to sign in again.'));
        }

        $response = Http::asForm()->timeout(8)->post(self::TOKEN_URL, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connector->refresh_token,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
        ]);

        if ($response->json('error') === 'invalid_grant') {
            throw new RuntimeException(self::t('Google access was removed from your Google account. Reconnect to allow it again.'));
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token)) {
            throw new RuntimeException(self::t('Google would not renew access (HTTP :status). Try again, or reconnect.', [
                'status' => $response->status(),
            ]));
        }

        $connector->forceFill([
            'access_token' => $token,
            'expires_at' => now()->addSeconds((int) ($response->json('expires_in') ?? 3600)),
        ])->save();

        return $token;
    }

    /**
     * A translated sentence, always a string (see ConnectorDelivery::line).
     *
     * @param  array<string, mixed>  $replace
     */
    private static function t(string $key, array $replace = []): string
    {
        $line = __($key, $replace);

        return is_string($line) ? $line : $key;
    }

    private static function client(string $token): PendingRequest
    {
        return Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->withUserAgent(config('app.name').' Connectors');
    }

    /**
     * The decoded body of a successful response, or Google's own reason.
     *
     * @return array<string, mixed>
     */
    private static function check(Response $response): array
    {
        if ($response->successful()) {
            return (array) $response->json();
        }

        $reason = $response->json('error.message') ?? $response->json('error_description');

        throw new RuntimeException(is_string($reason) && $reason !== ''
            ? self::t('Google said: :reason', ['reason' => $reason])
            : self::t('Google answered with an error (HTTP :status).', ['status' => $response->status()]));
    }

    /**
     * @return array<string, mixed>
     */
    private static function createSheet(PendingRequest $google): array
    {
        $sheet = self::check($google->post('https://sheets.googleapis.com/v4/spreadsheets', [
            'properties' => ['title' => self::t('Tawasul activity')],
            'sheets' => [['properties' => ['title' => 'Tawasul', 'gridProperties' => ['frozenRowCount' => 1]]]],
        ]));

        self::check($google->post(
            'https://sheets.googleapis.com/v4/spreadsheets/'.$sheet['spreadsheetId'].'/values/'.rawurlencode('Tawasul!A1').':append?valueInputOption=RAW',
            ['values' => [array_map(fn (string $heading): string => self::t($heading), ['Received', 'Type', 'Profile', 'Name', 'Email', 'Phone', 'When', 'Rating', 'Message'])]],
        ));

        return [
            'spreadsheet_id' => $sheet['spreadsheetId'],
            'spreadsheet_url' => $sheet['spreadsheetUrl'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $payload
     */
    private static function calendarEvent(PendingRequest $google, string $provider, array $settings, array $payload): Response
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'];
        $zone = (string) ($settings['timezone'] ?? config('app.timezone'));
        $start = CarbonImmutable::parse((string) $d['starts_at_local']);
        $end = $start->addMinutes((int) ($d['duration_minutes'] ?? 30));
        $meet = $provider === 'google_meet';
        $guest = filled($d['email'] ?? null) ? (string) $d['email'] : null;

        $event = [
            'summary' => ($meet ? self::t('Meeting with :name', ['name' => $d['name'] ?? self::t('a visitor')])
                : self::t('Appointment with :name', ['name' => $d['name'] ?? self::t('a visitor')])),
            'description' => trim(self::t('Booked on :name\'s card.', ['name' => $payload['profile']['name'] ?? ''])
                ."\n".($guest !== null ? self::t('Email: :email', ['email' => $guest])."\n" : '')
                .(filled($d['phone'] ?? null) ? self::t('Phone: :phone', ['phone' => $d['phone']]) : '')),
            // Wall-clock time in the calendar's own zone, as the visitor chose it.
            'start' => ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => $zone],
            'end' => ['dateTime' => $end->format('Y-m-d\TH:i:s'), 'timeZone' => $zone],
            'attendees' => $guest !== null ? [['email' => $guest]] : [],
        ];

        if ($meet) {
            $event['conferenceData'] = ['createRequest' => [
                'requestId' => (string) Str::uuid(),
                'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
            ]];
        }

        $query = http_build_query(array_filter([
            'sendUpdates' => $guest !== null ? 'all' : 'none',
            'conferenceDataVersion' => $meet ? 1 : null,
        ]));

        return $google->post('https://www.googleapis.com/calendar/v3/calendars/primary/events?'.$query, $event);
    }

    /**
     * The email, as Gmail's API wants it: a whole RFC 822 message, base64url.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function mail(string $to, array $payload): string
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];
        $name = $payload['profile']['name'] ?? self::t('your card');

        [$subject, $body, $replyTo] = match ($payload['event']) {
            'inquiry.received' => [
                self::t('New enquiry for :profile from :name', ['profile' => $name, 'name' => $d['name'] ?? '']),
                self::t(':name wrote:', ['name' => ($d['name'] ?? '').' ('.($d['email'] ?? '').(filled($d['phone'] ?? null) ? ', '.$d['phone'] : '').')'])."\n\n".($d['message'] ?? ''),
                $d['email'] ?? null,
            ],
            'appointment.booked' => [
                self::t('New booking for :profile: :date at :time', ['profile' => $name, 'date' => $d['date'] ?? '', 'time' => $d['time'] ?? '']),
                self::t(':name booked :date at :time.', ['name' => $d['name'] ?? self::t('A visitor'), 'date' => $d['date'] ?? '', 'time' => $d['time'] ?? ''])."\n"
                    .(filled($d['email'] ?? null) ? self::t('Email: :email', ['email' => $d['email']])."\n" : '')
                    .(filled($d['phone'] ?? null) ? self::t('Phone: :phone', ['phone' => $d['phone']])."\n" : ''),
                $d['email'] ?? null,
            ],
            'review.submitted' => [
                self::t('New :rating★ review for :profile', ['rating' => $d['rating'] ?? '', 'profile' => $name]),
                self::t(':name wrote:', ['name' => $d['author'] ?? ''])."\n\n".($d['comment'] ?? '')."\n\n".self::t('It is waiting for your approval.'),
                null,
            ],
            default => [
                self::t('Tawasul is connected to Gmail'),
                self::t('This is a test. New enquiries, bookings and reviews will arrive like this.'),
                null,
            ],
        };

        $body .= "\n\n— ".($payload['profile']['url'] ?? '');

        // Header values come from visitors: no line breaks may get through.
        $clean = fn (string $value): string => str_replace(["\r", "\n"], ' ', $value);
        $replyTo = is_string($replyTo) && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;

        $message = implode("\r\n", array_filter([
            'To: '.$clean($to),
            $replyTo !== null ? 'Reply-To: '.$clean($replyTo) : null,
            'Subject: =?UTF-8?B?'.base64_encode($clean((string) $subject)).'?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ]))."\r\n\r\n".chunk_split(base64_encode($body));

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, string|int>
     */
    private static function row(array $payload, string $zone): array
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];

        return [
            CarbonImmutable::parse((string) $payload['occurred_at'])->setTimezone($zone)->format('Y-m-d H:i'),
            self::kind($payload['event']),
            $payload['profile']['name'] ?? '',
            $d['name'] ?? $d['author'] ?? '',
            $d['email'] ?? '',
            $d['phone'] ?? '',
            filled($d['date'] ?? null) ? $d['date'].' '.($d['time'] ?? '') : '',
            $d['rating'] ?? '',
            $d['message'] ?? $d['comment'] ?? '',
        ];
    }

    private static function kind(string $event): string
    {
        return match ($event) {
            'inquiry.received' => self::t('Enquiry'),
            'appointment.booked' => self::t('Booking'),
            'review.submitted' => self::t('Review'),
            'order.received' => self::t('Order'),
            default => self::t('Test'),
        };
    }

    /**
     * The newest entry goes on top, as a heading with its details below.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function docAppend(PendingRequest $google, string $document, array $payload): Response
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];

        $title = match ($payload['event']) {
            'inquiry.received' => self::t('Enquiry from :name', ['name' => $d['name'] ?? '']),
            'appointment.booked' => self::t('Booking: :name, :date :time', ['name' => $d['name'] ?? self::t('a visitor'), 'date' => $d['date'] ?? '', 'time' => $d['time'] ?? '']),
            'review.submitted' => self::t(':rating★ review from :name', ['rating' => $d['rating'] ?? '', 'name' => $d['author'] ?? '']),
            default => self::t('Test from Tawasul'),
        };

        $lines = array_values(array_filter([
            filled($d['email'] ?? null) ? self::t('Email: :email', ['email' => $d['email']]) : null,
            filled($d['phone'] ?? null) ? self::t('Phone: :phone', ['phone' => $d['phone']]) : null,
            $d['message'] ?? $d['comment'] ?? null,
            self::t('Received :time on :name', ['time' => $payload['occurred_at'], 'name' => $payload['profile']['name'] ?? self::t('your card')]),
        ]));

        $text = $title."\n".implode("\n", $lines)."\n\n";
        // The Docs API counts in UTF-16 code units.
        $titleEnd = 1 + intdiv(strlen((string) mb_convert_encoding($title, 'UTF-16LE', 'UTF-8')), 2);

        return $google->post("https://docs.googleapis.com/v1/documents/{$document}:batchUpdate", [
            'requests' => [
                ['insertText' => ['location' => ['index' => 1], 'text' => $text]],
                ['updateParagraphStyle' => [
                    'range' => ['startIndex' => 1, 'endIndex' => $titleEnd],
                    'paragraphStyle' => ['namedStyleType' => 'HEADING_2'],
                    'fields' => 'namedStyleType',
                ]],
            ],
        ]);
    }

    /**
     * One text file per event in the Tawasul folder.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function driveFile(PendingRequest $google, string $folder, array $payload): Response
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];
        $kind = self::kind($payload['event']);
        $who = $d['name'] ?? $d['author'] ?? self::t('visitor');
        $stamp = CarbonImmutable::parse((string) $payload['occurred_at'])->format('Y-m-d H.i');

        $text = implode("\n", array_filter([
            $kind.' — '.$who,
            filled($d['email'] ?? null) ? self::t('Email: :email', ['email' => $d['email']]) : null,
            filled($d['phone'] ?? null) ? self::t('Phone: :phone', ['phone' => $d['phone']]) : null,
            filled($d['date'] ?? null) ? self::t('When: :date :time', ['date' => $d['date'], 'time' => $d['time'] ?? '']) : null,
            filled($d['rating'] ?? null) ? self::t('Rating: :rating/5', ['rating' => $d['rating']]) : null,
            $d['message'] ?? $d['comment'] ?? null,
        ]))."\n\n".json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $boundary = 'tawasul'.Str::random(16);
        $metadata = json_encode([
            'name' => "{$stamp} {$kind} - {$who}.txt",
            'parents' => [$folder],
            'mimeType' => 'text/plain',
        ]);

        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n{$metadata}\r\n"
            ."--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$text}\r\n"
            ."--{$boundary}--";

        return $google->withBody($body, "multipart/related; boundary={$boundary}")
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private static function task(array $payload): array
    {
        /** @var array<string, mixed> $d */
        $d = $payload['data'] ?? [];

        return match ($payload['event']) {
            'inquiry.received' => [
                'title' => self::t('Reply to :name', ['name' => $d['name'] ?? '']),
                'notes' => ($d['message'] ?? '')."\n\n".($d['email'] ?? '').(filled($d['phone'] ?? null) ? ' · '.$d['phone'] : ''),
            ],
            'appointment.booked' => [
                'title' => self::t('Appointment with :name, :date :time', ['name' => $d['name'] ?? self::t('a visitor'), 'date' => $d['date'] ?? '', 'time' => $d['time'] ?? '']),
                'notes' => implode(' · ', array_filter([$d['email'] ?? null, $d['phone'] ?? null])),
            ],
            'review.submitted' => [
                'title' => self::t('Approve :rating★ review from :name', ['rating' => $d['rating'] ?? '', 'name' => $d['author'] ?? '']),
                'notes' => (string) ($d['comment'] ?? ''),
            ],
            default => ['title' => self::t('Tawasul is connected to Google Tasks')],
        };
    }
}
