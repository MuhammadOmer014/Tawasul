<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use App\Support\PublicProfiles;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A public card opens in the language its owner set for it.
 *
 * Only for visitors who have not chosen a language of their own, which always
 * wins, and only when the card's language is one the app speaks: a card in
 * Arabic keeps the site default around it. Runs before the controller, so
 * validation messages on the card's forms come out in the same language.
 */
class UseCardLanguage
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Locales::chosenBy($request) === null) {
            // A card that does not exist is the controller's 404 to give.
            $locale = rescue(fn () => PublicProfiles::resolve($request)->locale, null, report: false);

            if (Locales::supports($locale)) {
                app()->setLocale($locale);
            }
        }

        return $next($request);
    }
}
