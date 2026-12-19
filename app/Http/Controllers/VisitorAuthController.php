<?php

namespace App\Http\Controllers;

use App\Models\Visitor;
use App\Support\SocialProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class VisitorAuthController extends Controller
{
    /**
     * The session key holding where to return after signing in.
     */
    private const INTENDED = 'visitor.intended';

    /**
     * Send the visitor off to the provider.
     */
    public function redirect(Request $request, string $provider): SymfonyRedirect
    {
        $label = SocialProviders::label($provider);

        abort_if($label === null, 404);

        // The button is always offered, so say plainly when the credentials
        // for it have not been added yet instead of failing at the provider.
        if (! SocialProviders::isConfigured($provider)) {
            // Its own key: a public page shows only what was meant for a visitor,
            // never an error left over from the owner's dashboard.
            return back()->with('visitorError', __(':provider sign-in is not available yet.', [
                'provider' => $label,
            ]));
        }

        // Only ever return to a page on this site. Kept as a path rather than
        // a full URL, so it works whichever address the site was opened on
        // (localhost while developing, the real domain later).
        $request->session()->put(
            self::INTENDED,
            $this->localPath(url()->previous(), $request),
        );

        return $this->driver($provider)->redirect();
    }

    /**
     * Take the visitor back, signing them in.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(SocialProviders::isConfigured($provider), 404);

        try {
            $account = $this->driver($provider)->user();
        } catch (\Throwable $e) {
            // Saying no on the provider's screen comes back as ?error=; anything
            // else (an expired state, a network or certificate failure) is a
            // fault worth finding in the log, not just a quiet trip back.
            if (! $request->has('error')) {
                report($e);
            }

            return $this->back($request)->with('status', __('Sign in was cancelled.'));
        }

        $visitor = Visitor::updateOrCreate(
            ['provider' => $provider, 'provider_id' => $account->getId()],
            [
                'name' => $account->getName() ?? $account->getNickname() ?? __('Visitor'),
                'email' => $account->getEmail(),
                'avatar_url' => $account->getAvatar(),
            ],
        );

        Auth::guard('visitor')->login($visitor, remember: true);
        $request->session()->regenerate();

        return $this->back($request);
    }

    /**
     * Sign the visitor out again.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('visitor')->logout();

        return back();
    }

    /**
     * The driver pointed at this flow's callback.
     *
     * Owners and visitors come back to different URLs, so neither can rely on
     * the single redirect in the services config.
     */
    private function driver(string $provider): SocialiteProvider
    {
        // Set before resolving, since the driver reads its redirect out of the
        // config when it is built.
        config([
            "services.{$provider}.redirect" => route('visitor.callback', $provider),
        ]);

        return Socialite::driver($provider);
    }

    /**
     * Return to the page the visitor started from.
     */
    private function back(Request $request): RedirectResponse
    {
        $intended = $request->session()->pull(self::INTENDED);

        return redirect(is_string($intended) ? $intended : '/');
    }

    /**
     * The path and query of a URL on this site, or null for anywhere else.
     *
     * Guards against an open redirect: a URL on another host, or one written
     * to look like a path but read by browsers as a host ("//evil.test"), is
     * never followed.
     */
    private function localPath(string $url, Request $request): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (is_string($host) && ! in_array($host, [$request->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)], true)) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return null;
        }

        $query = parse_url($url, PHP_URL_QUERY);

        return is_string($query) && $query !== '' ? $path.'?'.$query : $path;
    }
}
