<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Connector;
use App\Rules\ConnectorWebhookUrl;
use App\Support\ConnectorCatalogue;
use App\Support\ConnectorDelivery;
use App\Support\GoogleConnect;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Response as InertiaResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * The services a user connects their card to.
 *
 * Webhook connectors work: new enquiries, bookings and reviews are posted
 * to them. That covers chat apps and automations, and the Google apps
 * (Gmail, Calendar, Meet, Sheets…) through an Apps Script the user deploys
 * in their own account, or by signing in with Google (a consent popup, see
 * GoogleConnect) when this install has a Google OAuth client. OAuth
 * connectors (Outlook, Zoom) need a provider
 * sign-in that is not built yet; they show as coming soon and refuse to
 * connect. See ConnectorCatalogue.
 */
class ConnectorController extends Controller
{
    /**
     * What can be connected, and what already is.
     */
    public function index(Request $request): InertiaResponse
    {
        $linked = $request->user('web')->connectors()->get()->keyBy('provider');

        return inertia('owner/connectors/index', [
            'connectors' => array_map(function (array $provider) use ($linked): array {
                /** @var Connector|null $connector */
                $connector = $linked->get($provider['key']);

                return [
                    ...$provider,
                    'isConnected' => $connector?->isConnected() ?? false,
                    'accountLabel' => $connector?->account_label,
                    'events' => $connector !== null ? ($connector->events ?? []) : [],
                    'connectedAt' => $connector?->connected_at?->diffForHumans(),
                    'lastDeliveredAt' => $connector?->last_delivered_at?->diffForHumans(),
                    'lastError' => $connector?->last_error,
                    'connectedVia' => $connector === null ? null
                        : (GoogleConnect::uses($connector) ? 'google' : 'webhook'),
                    'link' => $connector?->settings['spreadsheet_url'] ?? null,
                ];
            }, ConnectorCatalogue::all()),
            'events' => ConnectorCatalogue::events(),
        ]);
    }

    /**
     * Connect a service: save its webhook address and what to send it.
     */
    public function store(Request $request, string $provider): RedirectResponse
    {
        abort_unless(ConnectorCatalogue::has($provider), 404);

        if (! ConnectorCatalogue::isAvailable($provider)) {
            return back()->with('error', __(':provider is coming soon. Nothing has been connected.', [
                'provider' => ConnectorCatalogue::label($provider),
            ]));
        }

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048', new ConnectorWebhookUrl($provider)],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(array_keys(ConnectorCatalogue::EVENTS))],
        ], [
            'events.required' => __('Choose at least one thing to send.'),
            'events.min' => __('Choose at least one thing to send.'),
        ]);

        Connector::updateOrCreate(
            ['user_id' => $request->user('web')->id, 'provider' => $provider],
            [
                'settings' => ['url' => $validated['url']],
                'events' => array_values(array_unique($validated['events'])),
                'account_label' => $this->mask($validated['url']),
                'connected_at' => now(),
                'last_error' => null,
            ],
        );

        return back()->with('status', __(':provider connected.', [
            'provider' => ConnectorCatalogue::label($provider),
        ]));
    }

    /**
     * Change which events a connected service is sent.
     */
    public function update(Request $request, string $provider): RedirectResponse
    {
        $connector = $this->connector($request, $provider);

        $validated = $request->validate([
            'events' => ['present', 'array'],
            'events.*' => ['string', Rule::in(array_keys(ConnectorCatalogue::EVENTS))],
        ]);

        $connector->forceFill(['events' => array_values(array_unique($validated['events']))])->save();

        return back()->with('status', __('Notifications updated.'));
    }

    /**
     * Send a test message now, so the user sees it arrive.
     */
    public function test(Request $request, string $provider): RedirectResponse
    {
        $connector = $this->connector($request, $provider);
        $user = $request->user('web');
        $profile = $user->currentProfile()->first() ?? $user->profiles()->first();

        if ($profile === null) {
            return back()->with('error', __('Create a profile first, so the test has something to describe.'));
        }

        $error = ConnectorDelivery::send($connector, ConnectorDelivery::payload($profile, 'connector.test', [
            'message' => __('Test message from :app.', ['app' => config('app.name')]),
        ]));

        return $error === null
            ? back()->with('status', __('Test sent to :provider. Check that it arrived.', [
                'provider' => ConnectorCatalogue::label($provider),
            ]))
            : back()->with('error', $error);
    }

    /**
     * Disconnect a service.
     */
    public function destroy(Request $request, string $provider): RedirectResponse
    {
        abort_unless(ConnectorCatalogue::has($provider), 404);

        $connector = $request->user('web')->connectors()->where('provider', $provider)->first();

        if ($connector !== null && GoogleConnect::uses($connector)) {
            GoogleConnect::revoke($connector);
        }

        $connector?->delete();

        return back()->with('status', __(':provider disconnected.', [
            'provider' => ConnectorCatalogue::label($provider),
        ]));
    }

    /** Whether the Google sign-in being finished was opened in a popup. */
    private bool $popup = false;

    /**
     * Open Google's consent screen for one app. Runs in a popup; the events
     * chosen in the wizard ride along in the session until Google sends the
     * user back.
     */
    public function googleRedirect(Request $request, string $provider): SymfonyRedirect|RedirectResponse
    {
        abort_unless(GoogleConnect::supports($provider), 404);

        if (! GoogleConnect::isConfigured()) {
            return to_route('owner.connectors.index')->with('error', __('Signing in with Google is not set up on this site yet. Use the script method instead.'));
        }

        $events = array_values(array_intersect(
            (array) $request->query('events', []),
            array_keys(ConnectorCatalogue::EVENTS),
        ));

        $request->session()->put('connectors.google', [
            'provider' => $provider,
            'events' => $events !== [] ? $events : ConnectorCatalogue::suggested($provider),
            // Opened in a popup (not the whole tab), so the result page closes itself.
            'popup' => $request->boolean('popup'),
        ]);

        return $this->google()
            ->scopes([GoogleConnect::scope($provider)])
            ->with([
                // A refresh token, so deliveries keep working after an hour.
                'access_type' => 'offline',
                'prompt' => 'consent',
                'include_granted_scopes' => 'true',
            ])
            ->redirect();
    }

    /**
     * Where Google sends the user back. Saves the connection, then the page
     * tells the window that opened the popup and closes itself.
     */
    public function googleCallback(Request $request): View
    {
        $pending = $request->session()->pull('connectors.google');
        $provider = is_array($pending) ? (string) ($pending['provider'] ?? '') : '';
        $this->popup = is_array($pending) && ($pending['popup'] ?? false) === true;

        if (! GoogleConnect::available($provider)) {
            return $this->popupResult($provider, false, __('This sign-in has expired. Start again from Connectors.'));
        }

        $label = (string) ConnectorCatalogue::label($provider);

        if ($request->filled('error')) {
            return $this->popupResult($provider, false, __('Google sign-in was cancelled. Nothing was connected.'));
        }

        try {
            /** @var GoogleUser $account */
            $account = $this->google()->user();
        } catch (\Throwable $e) {
            // Saying no on the provider's screen comes back as ?error=; anything
            // else (an expired state, a network or certificate failure) is a
            // fault worth finding in the log, not just a quiet trip back.
            if (! $request->has('error')) {
                report($e);
            }

            return $this->popupResult($provider, false, __('Google sign-in did not complete. Try again.'));
        }

        // With granular consent the user can untick our one permission.
        if (! in_array(GoogleConnect::scope($provider), $account->approvedScopes, true)) {
            return $this->popupResult($provider, false, __('Google did not grant access to :provider. Try again and tick the box Google shows.', [
                'provider' => $label,
            ]));
        }

        if (blank($account->refreshToken)) {
            return $this->popupResult($provider, false, __('Google did not allow lasting access. Remove this app at myaccount.google.com/permissions, then try again.'));
        }

        try {
            $prepared = GoogleConnect::prepare($provider, $account->token);
        } catch (\RuntimeException $error) {
            // Kept in the log too: the popup closes, and with it the only
            // place the reason was shown.
            Log::warning('Google connector setup failed', ['provider' => $provider, 'reason' => $error->getMessage()]);

            return $this->popupResult($provider, false, $error->getMessage());
        }

        $email = $account->getEmail();

        Connector::updateOrCreate(
            ['user_id' => $request->user('web')->id, 'provider' => $provider],
            [
                'settings' => ['via' => 'google', 'email' => $email, ...$prepared],
                'events' => $pending['events'] ?? ConnectorCatalogue::suggested($provider),
                'access_token' => $account->token,
                'refresh_token' => $account->refreshToken,
                'expires_at' => now()->addSeconds((int) ($account->expiresIn ?: 3600)),
                'account_label' => 'Google · '.($email ?? __('your account')),
                'connected_at' => now(),
                'last_error' => null,
            ],
        );

        return $this->popupResult($provider, true, __(':provider connected.', ['provider' => $label]));
    }

    /**
     * The page that closes the popup and reports back to the opener. Without
     * an opener (popups blocked, so the whole tab went to Google) it sends
     * the user to Connectors with the same message as a flash.
     */
    private function popupResult(string $provider, bool $ok, string $message): View
    {
        // Only a tab that went to Google whole needs the flash, to show on
        // Connectors. A popup hands its result to the page that opened it,
        // and a flash would linger for whatever page loads next.
        if (! $this->popup) {
            session()->flash($ok ? 'status' : 'error', $message);
        }

        return view('connectors.google-callback', [
            'result' => ['type' => 'tawasul:google', 'provider' => $provider, 'ok' => $ok, 'message' => $message],
            'fallback' => route('owner.connectors.index'),
            'popup' => $this->popup,
        ]);
    }

    /**
     * Socialite's Google driver, pointed at this flow's callback (sign-in
     * uses the same client with a different one).
     */
    private function google(): GoogleProvider
    {
        config(['services.google.redirect' => route('owner.connectors.google.callback')]);

        /** @var GoogleProvider */
        return Socialite::driver('google');
    }

    /**
     * The signed-in user's connector for a provider, or a 404.
     */
    private function connector(Request $request, string $provider): Connector
    {
        abort_unless(ConnectorCatalogue::has($provider), 404);

        return $request->user('web')->connectors()
            ->where('provider', $provider)
            ->whereNotNull('connected_at')
            ->firstOrFail();
    }

    /**
     * Enough of the address to recognise it, never enough to use it.
     */
    private function mask(string $url): string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host.' · …'.substr($url, -4);
    }
}
