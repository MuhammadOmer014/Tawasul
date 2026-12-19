<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/**
 * Someone choosing the language they see the app in.
 */
class LocaleController extends Controller
{
    /**
     * Keep the choice on the account when signed in, and on the browser either
     * way so it outlasts signing out. An empty choice goes back to the default.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['nullable', 'string', Rule::in(array_keys(Locales::SUPPORTED))],
        ]);

        $locale = $data['locale'] ?? null;

        $request->user('web')?->forceFill(['interface_locale' => $locale])->save();

        Cookie::queue($locale === null
            ? Cookie::forget(Locales::COOKIE)
            : Cookie::make(Locales::COOKIE, $locale, 60 * 24 * 365 * 2));

        return back();
    }
}
