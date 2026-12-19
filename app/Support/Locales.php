<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * The languages the app can be used in, and which one a request gets.
 *
 * The admin picks one default for everybody. A signed-in person may pick
 * their own, kept on their account; anyone else may pick one for their
 * browser, kept in a cookie.
 */
final class Locales
{
    /**
     * Code => name, each in its own language so it can be found by someone who
     * cannot read the current one.
     *
     * @var array<string, string>
     */
    public const SUPPORTED = [
        'en' => 'English',
        'de' => 'Deutsch',
        'ar' => 'العربية',
    ];

    /**
     * Languages written right to left: the page is mirrored for them.
     *
     * @var list<string>
     */
    public const RIGHT_TO_LEFT = ['ar'];

    /**
     * The languages a card can be set to. Wider than the interface: a card in
     * Arabic is still shown with the site default around it.
     *
     * @var array<string, string>
     */
    public const CARD_LANGUAGES = [
        'en' => 'English',
        'de' => 'Deutsch',
        'ar' => 'العربية',
    ];

    public const COOKIE = 'locale';

    public const SETTING = 'default_locale';

    /**
     * Whether the value names a language we offer.
     *
     * @phpstan-assert-if-true string $locale
     */
    public static function supports(mixed $locale): bool
    {
        return is_string($locale) && isset(self::SUPPORTED[$locale]);
    }

    /**
     * The language everybody gets until they choose another.
     */
    public static function siteDefault(): string
    {
        foreach ([AppSetting::value(self::SETTING), config('app.default_locale')] as $locale) {
            if (self::supports($locale)) {
                return $locale;
            }
        }

        return 'en';
    }

    /**
     * The language for this request.
     */
    public static function forRequest(Request $request): string
    {
        return self::chosenBy($request) ?? self::siteDefault();
    }

    /**
     * The language this person picked themselves, if they have: on their
     * account when signed in, otherwise in their browser.
     */
    public static function chosenBy(Request $request): ?string
    {
        // Error pages for unknown addresses are drawn before the session has
        // started, so there is no account to ask; the browser's choice and
        // the default still apply.
        $user = $request->hasSession() ? $request->user('web') : null;

        if ($user instanceof User && self::supports($user->interface_locale)) {
            return $user->interface_locale;
        }

        $cookie = $request->cookie(self::COOKIE);

        return self::supports($cookie) ? $cookie : null;
    }

    /**
     * Which way the language reads, for the page's dir attribute.
     */
    public static function direction(?string $locale = null): string
    {
        return in_array($locale ?? app()->getLocale(), self::RIGHT_TO_LEFT, true) ? 'rtl' : 'ltr';
    }

    /**
     * The card languages, for a picker.
     *
     * @return array<int, array{code: string, label: string}>
     */
    public static function cardOptions(): array
    {
        return array_map(
            fn (string $code, string $label): array => ['code' => $code, 'label' => $label],
            array_keys(self::CARD_LANGUAGES),
            self::CARD_LANGUAGES,
        );
    }

    /**
     * Run something in another language, then go back.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function using(string $locale, Closure $callback): mixed
    {
        $previous = app()->getLocale();

        app()->setLocale($locale);

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * Every language, for a picker.
     *
     * @return array<int, array{code: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (string $code, string $label): array => ['code' => $code, 'label' => $label],
            array_keys(self::SUPPORTED),
            self::SUPPORTED,
        );
    }
}
