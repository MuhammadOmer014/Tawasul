<?php

namespace App\Support;

/**
 * The services a user may connect, the events they can be sent, and the
 * guide shown for setting each one up.
 *
 * Every connector that works today delivers by webhook: the user pastes an
 * address and new enquiries, bookings and reviews are posted to it. They
 * get that address one of two ways:
 *
 * - "paste": the service hands it over (Slack, Discord, Teams, Google Chat,
 *   Zapier, Make, any HTTPS endpoint).
 * - "apps_script": the user deploys a small Google Apps Script we provide
 *   into their own Google account as a web app (Gmail, Calendar, Meet,
 *   Sheets, Docs, Drive, Contacts, Tasks). It runs as them, so it can use
 *   their Google apps without us holding any Google credentials.
 *
 * "oauth" connectors need a sign-in handshake with the provider, which is
 * not built yet. They are listed as coming soon and cannot be connected.
 */
final class ConnectorCatalogue
{
    /**
     * What a connector can be told about.
     *
     * @var array<string, array{label: string, description: string}>
     */
    public const EVENTS = [
        'inquiry.received' => [
            'label' => 'New enquiries',
            'description' => 'When a visitor sends a message from your card.',
        ],
        'appointment.booked' => [
            'label' => 'New bookings',
            'description' => 'When a visitor books an appointment.',
        ],
        'review.submitted' => [
            'label' => 'New reviews',
            'description' => 'When a visitor leaves a review to approve.',
        ],
        'order.received' => [
            'label' => 'New orders',
            'description' => 'When a visitor orders a product from your shop.',
        ],
    ];

    private const ALL_EVENTS = ['inquiry.received', 'appointment.booked', 'review.submitted', 'order.received'];

    private const APPS_SCRIPT_HOSTS = ['script.google.com'];

    private const APPS_SCRIPT_PLACEHOLDER = 'https://script.google.com/macros/s/…/exec';

    private const APPS_SCRIPT_DOCS = 'https://developers.google.com/apps-script/guides/web';

    /**
     * @var array<string, array{
     *     label: string,
     *     description: string,
     *     category: string,
     *     kind: 'webhook'|'oauth',
     *     setup?: 'paste'|'apps_script',
     *     placeholder?: string,
     *     hosts?: array<int, string>,
     *     steps?: array<int, string>,
     *     script?: string,
     *     open?: array{label: string, url: string},
     *     docs?: string,
     *     tips?: array<int, string>,
     *     receives?: string,
     *     suggested?: array<int, string>,
     *     note?: string,
     * }>
     */
    private const PROVIDERS = [
        // ── Google Workspace ────────────────────────────────────────────
        'google_mail' => [
            'label' => 'Gmail',
            'description' => 'Get an email for every enquiry, booking and review. Hit reply to answer the visitor.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'gmail',
            'receives' => 'An email in your Gmail inbox for each event, with Reply-To set to the visitor.',
            'suggested' => self::ALL_EVENTS,
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
        ],
        'google_calendar' => [
            'label' => 'Google Calendar',
            'description' => 'Add every booking to your calendar and invite the visitor.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'calendar',
            'receives' => 'A 30-minute calendar event for each booking. The visitor gets an invitation if they left an email.',
            'suggested' => ['appointment.booked'],
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
        ],
        'google_meet' => [
            'label' => 'Google Meet',
            'description' => 'Give every booking a Meet link, sent to you and the visitor.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'meet',
            'receives' => 'A calendar event with a Google Meet link for each booking, emailed to the visitor.',
            'suggested' => ['appointment.booked'],
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
            'note' => 'One extra step: add the "Google Calendar API" service in the editor (the + next to Services).',
        ],
        'google_chat' => [
            'label' => 'Google Chat',
            'description' => 'Post a message in a Chat space whenever something comes in.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://chat.googleapis.com/v1/spaces/…/messages?key=…',
            'hosts' => ['chat.googleapis.com'],
            'steps' => [
                'In Google Chat, open the space the messages should go to.',
                'Click the space name, then "Apps & integrations", then "Webhooks".',
                'Add a webhook, name it "Tawasul", and save.',
                'Copy the webhook URL and paste it below.',
            ],
            'docs' => 'https://developers.google.com/workspace/chat/quickstart/webhooks',
            'tips' => [
                'Webhooks are only offered in Google Workspace (business) accounts, not personal Gmail.',
                'If "Webhooks" is missing, your Workspace admin may have turned off incoming webhooks.',
            ],
            'receives' => 'A short message in the space for each event.',
            'suggested' => self::ALL_EVENTS,
        ],
        'google_sheets' => [
            'label' => 'Google Sheets',
            'description' => 'Log every enquiry, booking and review as a new row.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'sheets',
            'receives' => 'A row per event in a "Tawasul" tab: time, type, name, email, phone, date, rating and message.',
            'suggested' => self::ALL_EVENTS,
            'open' => ['label' => 'New Google Sheet', 'url' => 'https://sheets.new'],
            'note' => 'Start from the spreadsheet: open it, then Extensions → Apps Script, so the script writes to that sheet.',
        ],
        'google_docs' => [
            'label' => 'Google Docs',
            'description' => 'Keep a running activity log in one Google Doc.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'docs',
            'receives' => 'A "Tawasul activity" document in your Drive, newest entry at the top.',
            'suggested' => self::ALL_EVENTS,
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
        ],
        'google_drive' => [
            'label' => 'Google Drive',
            'description' => 'Save each enquiry, booking and review as a file in a Drive folder.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'drive',
            'receives' => 'A text file per event in a "Tawasul" folder, with the full details attached.',
            'suggested' => self::ALL_EVENTS,
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
        ],
        'google_contacts' => [
            'label' => 'Google Contacts',
            'description' => 'Save everyone who enquires or books as a contact.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'contacts',
            'receives' => 'A new contact (name, email, phone) with a note saying how they found you.',
            'suggested' => ['inquiry.received', 'appointment.booked'],
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
            'note' => 'One extra step: add the "People API" service in the editor (the + next to Services).',
        ],
        'google_tasks' => [
            'label' => 'Google Tasks',
            'description' => 'Turn each enquiry, booking and review into a to-do.',
            'category' => 'Google Workspace',
            'kind' => 'webhook',
            'setup' => 'apps_script',
            'script' => 'tasks',
            'receives' => 'A task such as "Reply to Rami" or "Approve 5★ review", in your default list.',
            'suggested' => self::ALL_EVENTS,
            'open' => ['label' => 'New Apps Script project', 'url' => 'https://script.google.com/home/projects/create'],
            'note' => 'One extra step: add the "Google Tasks API" service in the editor (the + next to Services).',
        ],

        // ── Messaging ───────────────────────────────────────────────────
        'slack' => [
            'label' => 'Slack',
            'description' => 'Post new enquiries, bookings and reviews to a channel.',
            'category' => 'Messaging',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://hooks.slack.com/services/…',
            'hosts' => ['hooks.slack.com'],
            'steps' => [
                'Go to api.slack.com/apps and click "Create New App" → "From scratch".',
                'Open "Incoming Webhooks" and switch it on.',
                'Click "Add New Webhook to Workspace" and pick the channel.',
                'Copy the Webhook URL (it starts with https://hooks.slack.com/services/) and paste it below.',
            ],
            'docs' => 'https://api.slack.com/messaging/webhooks',
            'tips' => [
                'To post to a private channel, invite the app to it first.',
                'If messages stop, the app may have been removed from the workspace; add a new webhook.',
            ],
            'receives' => 'A message in the channel for each event, with the visitor\'s details.',
            'suggested' => self::ALL_EVENTS,
        ],
        'discord' => [
            'label' => 'Discord',
            'description' => 'Get a message in your server whenever something comes in.',
            'category' => 'Messaging',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://discord.com/api/webhooks/…',
            'hosts' => ['discord.com', 'discordapp.com'],
            'steps' => [
                'Open Server Settings → Integrations → Webhooks.',
                'Click "New Webhook", name it "Tawasul" and choose its channel.',
                'Click "Copy Webhook URL" and paste it below.',
            ],
            'docs' => 'https://support.discord.com/hc/en-us/articles/228383668-Intro-to-Webhooks',
            'tips' => ['You need the "Manage Webhooks" permission on the server.'],
            'receives' => 'A message in the channel for each event.',
            'suggested' => self::ALL_EVENTS,
        ],
        'microsoft_teams' => [
            'label' => 'Microsoft Teams',
            'description' => 'Send a card to a Teams channel for each new event.',
            'category' => 'Messaging',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://…logic.azure.com/workflows/…',
            'hosts' => ['webhook.office.com', 'logic.azure.com', 'powerplatform.com'],
            'steps' => [
                'In the channel, click ⋯ → "Workflows".',
                'Choose "Post to a channel when a webhook request is received".',
                'Pick the team and channel, then finish the setup.',
                'Copy the URL it shows you and paste it below.',
            ],
            'docs' => 'https://support.microsoft.com/en-us/office/create-incoming-webhooks-with-workflows-for-microsoft-teams-8ae491c7-0394-4861-ba59-055e33f75498',
            'tips' => ['Old "Incoming Webhook" connector URLs (webhook.office.com) still work, but Microsoft is retiring them; prefer Workflows.'],
            'receives' => 'An adaptive card in the channel for each event.',
            'suggested' => self::ALL_EVENTS,
        ],

        // ── Automation ──────────────────────────────────────────────────
        'zapier' => [
            'label' => 'Zapier',
            'description' => 'Start a Zap from your card: CRMs, sheets, email and 6,000 more apps.',
            'category' => 'Automation',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://hooks.zapier.com/hooks/catch/…',
            'hosts' => ['hooks.zapier.com'],
            'steps' => [
                'Create a Zap and choose "Webhooks by Zapier" as the trigger.',
                'Pick the "Catch Hook" event and continue.',
                'Copy the webhook URL Zapier shows you and paste it below.',
                'After connecting, click "Send a test message" so Zapier can see the fields, then build the rest of your Zap.',
            ],
            'docs' => 'https://zapier.com/apps/webhook/integrations',
            'tips' => ['Webhooks by Zapier needs a paid Zapier plan.'],
            'receives' => 'Structured JSON: event, occurred_at, profile and data fields to map.',
            'suggested' => self::ALL_EVENTS,
        ],
        'make' => [
            'label' => 'Make',
            'description' => 'Trigger a Make scenario with every enquiry, booking or review.',
            'category' => 'Automation',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://hook.eu1.make.com/…',
            'hosts' => ['make.com', 'integromat.com'],
            'steps' => [
                'Create a scenario that starts with Webhooks → "Custom webhook".',
                'Click "Add", name it, and copy the address it generates.',
                'Paste it below and connect.',
                'In Make, click "Run once", then send a test from here so Make learns the fields.',
            ],
            'docs' => 'https://www.make.com/en/help/tools/webhooks',
            'tips' => ['Make only learns the data structure while "Run once" is listening.'],
            'receives' => 'Structured JSON: event, occurred_at, profile and data fields to map.',
            'suggested' => self::ALL_EVENTS,
        ],
        'webhook' => [
            'label' => 'Webhook',
            'description' => 'Post JSON to any HTTPS endpoint you run, such as n8n or your own app.',
            'category' => 'Automation',
            'kind' => 'webhook',
            'setup' => 'paste',
            'placeholder' => 'https://example.com/hooks/tawasul',
            'steps' => [
                'Set up an HTTPS endpoint that accepts a JSON POST and answers 2xx.',
                'Paste its URL below.',
                'Each event arrives as {"event", "occurred_at", "profile", "data"}.',
            ],
            'tips' => [
                'Only public HTTPS addresses are accepted; local and private networks are refused.',
                'Requests time out after 8 seconds, so do slow work after you answer.',
            ],
            'receives' => 'Structured JSON for each event.',
            'suggested' => self::ALL_EVENTS,
        ],

        // ── Coming soon ─────────────────────────────────────────────────
        'microsoft_outlook' => [
            'label' => 'Outlook',
            'description' => 'Mail and calendar from a Microsoft account.',
            'category' => 'Email & calendar',
            'kind' => 'oauth',
        ],
        'zoom' => [
            'label' => 'Zoom',
            'description' => 'Create a Zoom room for each appointment.',
            'category' => 'Video',
            'kind' => 'oauth',
        ],
    ];

    /**
     * Every connector on offer, in display order, with its setup guide.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return array_map(function (array $provider, string $key): array {
            $appsScript = ($provider['setup'] ?? null) === 'apps_script';

            return [
                'key' => $key,
                'label' => $provider['label'],
                'description' => self::t($provider['description']),
                // Left in English: the page groups and describes by it.
                'category' => $provider['category'],
                'kind' => $provider['kind'],
                'setup' => $provider['setup'] ?? null,
                'available' => self::isAvailable($key),
                'placeholder' => $appsScript ? self::APPS_SCRIPT_PLACEHOLDER : ($provider['placeholder'] ?? null),
                'steps' => array_map(self::t(...), $appsScript ? self::appsScriptSteps($provider) : ($provider['steps'] ?? [])),
                'script' => $appsScript ? self::script($provider['script'] ?? '') : null,
                'open' => isset($provider['open'])
                    ? ['label' => self::t($provider['open']['label']), 'url' => $provider['open']['url']]
                    : null,
                'docs' => $appsScript ? self::APPS_SCRIPT_DOCS : ($provider['docs'] ?? null),
                'tips' => array_map(self::t(...), $appsScript ? self::appsScriptTips() : ($provider['tips'] ?? [])),
                'receives' => isset($provider['receives']) ? self::t($provider['receives']) : null,
                'suggested' => $provider['suggested'] ?? self::ALL_EVENTS,
                'note' => isset($provider['note']) ? self::t($provider['note']) : null,
                // Connect by signing in with Google, when this install can.
                'google' => GoogleConnect::available($key),
                'googleAccess' => GoogleConnect::access($key),
            ];
        }, self::PROVIDERS, array_keys(self::PROVIDERS));
    }

    /**
     * The same deploy steps every Apps Script connector follows.
     *
     * @param  array<string, mixed>  $provider
     * @return array<int, string>
     */
    private static function appsScriptSteps(array $provider): array
    {
        $start = ($provider['open']['url'] ?? null) === 'https://sheets.new'
            ? 'Open (or create) the Google Sheet to log to, then choose Extensions → Apps Script.'
            : 'Open script.google.com, signed in to the Google account to use, and create a new project.';

        return array_values(array_filter([
            $start,
            'Delete the sample code, then paste in the script below (use the Copy button) and click Save.',
            $provider['note'] ?? null,
            'Click Deploy → New deployment, choose the type "Web app".',
            'Set "Execute as" to Me and "Who has access" to Anyone, then click Deploy.',
            'Allow the permissions Google asks for. If it says the app is unverified, choose Advanced → Go to project: it is your own script.',
            'Copy the Web app URL (it ends in /exec) and paste it below.',
        ]));
    }

    /**
     * @return array<int, string>
     */
    private static function appsScriptTips(): array
    {
        return [
            'The address must end in /exec. A /dev address only works while you are signed in, so deliveries would fail.',
            '"Who has access" must be Anyone. "Anyone with a Google account" makes Google ask us to sign in, and the delivery fails.',
            'Changed the script? Deploy → Manage deployments → edit → Version: New version. The address stays the same.',
            'A failed test shows Google\'s error here. You can also open Executions in the script editor to see each run.',
            'The address is private: anyone who has it can post to your script. Disconnect and redeploy if it leaks.',
        ];
    }

    /**
     * A translated sentence, always a string.
     */
    private static function t(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }

    /**
     * The Apps Script source for a connector, as the user will paste it.
     */
    private static function script(string $name): ?string
    {
        $path = resource_path("connectors/google/{$name}.gs");

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    /**
     * The events a connector starts with switched on.
     *
     * @return array<int, string>
     */
    public static function suggested(string $provider): array
    {
        return self::PROVIDERS[$provider]['suggested'] ?? self::ALL_EVENTS;
    }

    /**
     * The events, for the toggles.
     *
     * @return array<int, array{key: string, label: string, description: string}>
     */
    public static function events(): array
    {
        return array_map(fn (array $event, string $key): array => [
            'key' => $key,
            'label' => self::t($event['label']),
            'description' => self::t($event['description']),
        ], self::EVENTS, array_keys(self::EVENTS));
    }

    /**
     * Whether the given key is one we offer.
     */
    public static function has(string $provider): bool
    {
        return isset(self::PROVIDERS[$provider]);
    }

    /**
     * The name shown for a connector.
     */
    public static function label(string $provider): ?string
    {
        return self::PROVIDERS[$provider]['label'] ?? null;
    }

    /**
     * Whether the connector delivers by webhook.
     */
    public static function isWebhook(string $provider): bool
    {
        return (self::PROVIDERS[$provider]['kind'] ?? null) === 'webhook';
    }

    /**
     * Whether the connector is one of our Google Apps Scripts, which answer
     * {"ok": true} when they worked and {"ok": false, "error": …} when not.
     */
    public static function isAppsScript(string $provider): bool
    {
        return (self::PROVIDERS[$provider]['setup'] ?? null) === 'apps_script';
    }

    /**
     * Whether a user can connect it on this install right now.
     *
     * Webhooks always can. OAuth connectors cannot until their handshake is
     * built, whatever credentials are configured.
     */
    public static function isAvailable(string $provider): bool
    {
        return self::isWebhook($provider);
    }

    /**
     * The hosts a webhook URL for this connector must live on, or null for
     * any public HTTPS host. A subdomain of a listed host also matches.
     *
     * @return array<int, string>|null
     */
    public static function hosts(string $provider): ?array
    {
        if (self::isAppsScript($provider)) {
            return self::APPS_SCRIPT_HOSTS;
        }

        return self::PROVIDERS[$provider]['hosts'] ?? null;
    }
}
