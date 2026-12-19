<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Turns Apple's posted sign-in answer into an ordinary visit to the callback.
 *
 * Apple sends people back with a form POST from its own site. The browser
 * leaves the session cookie off a cross-site POST, so handled here the sign-in
 * would start a fresh session with none of what was saved before leaving.
 * A redirect to the same address as a GET is a normal top-level visit, the
 * cookie comes along, and the usual callback takes it from there.
 */
class FormPostCallbackController extends Controller
{
    /**
     * The fields Apple posts back. `user` carries the name, sent only on the
     * very first sign-in, so it has to survive the hop.
     *
     * @var list<string>
     */
    private const FIELDS = ['code', 'state', 'user', 'error'];

    public function __invoke(Request $request, string $provider): RedirectResponse
    {
        abort_unless($provider === 'apple', 404);

        $query = http_build_query(array_filter(
            $request->only(self::FIELDS),
            fn (mixed $value): bool => is_string($value) && $value !== '',
        ));

        return redirect()->to($request->url().($query === '' ? '' : '?'.$query), 303);
    }
}
