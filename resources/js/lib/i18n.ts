import { createElement, Fragment } from 'react';
import type { ReactNode } from 'react';

/**
 * Translating the interface.
 *
 * Text is written in English in the code and looked up, word for word, in
 * lang/{locale}.json: the same files Laravel's __() reads, so the server and
 * the browser share one set of translations. Anything missing simply stays in
 * English.
 *
 * The file for the page's language is loaded once, before the app first draws
 * (see app.tsx). Changing language reloads the page, so nothing here has to
 * notice a switch while the app is running.
 *
 * Call t() while rendering or inside a function, never at the top of a module:
 * modules can load before the translations do.
 */

type Dictionary = Record<string, string>;

const loaders = import.meta.glob<Dictionary>('../../../lang/*.json', {
    import: 'default',
});

let current = 'en';
let dictionary: Dictionary = {};

/** Languages written right to left; keep in step with App\Support\Locales. */
const RIGHT_TO_LEFT = ['ar'];

/**
 * The language code the interface is in: 'en', 'de', 'ar'.
 */
export function localeCode(): string {
    return current;
}

/**
 * The locale to hand to Intl and toLocale…String for dates and numbers.
 *
 * Arabic keeps Western digits (0-9), as business software in the Gulf
 * usually does, so phone numbers, prices and dates read the same everywhere.
 */
export function locale(): string {
    return current === 'ar' ? 'ar-u-nu-latn' : current;
}

/**
 * Which way the interface reads.
 */
export function direction(): 'ltr' | 'rtl' {
    return RIGHT_TO_LEFT.includes(current) ? 'rtl' : 'ltr';
}

/**
 * Load the translations for a language. English needs none.
 */
export async function loadLocale(code: string): Promise<void> {
    const loader = loaders[`../../../lang/${code}.json`];

    dictionary = loader ? await loader() : {};
    current = code;
    document.documentElement.lang = code;
    document.documentElement.dir = direction();
}

type Plain = string | number;

function escapeRegExp(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Translate a piece of English text.
 *
 * Placeholders are written Laravel's way, as `:name`:
 *
 *     t('Welcome, :name', { name: user.name })
 *
 * A replacement may also be an element, to put a link inside a sentence
 * without cutting the sentence in two; the result is then an element too:
 *
 *     t('Already have an account? :link', { link: <TextLink …>{t('Sign in')}</TextLink> })
 */
export function t(key: string, replace?: Record<string, Plain>): string;
export function t(key: string, replace: Record<string, ReactNode>): ReactNode;
export function t(
    key: string,
    replace?: Record<string, ReactNode>,
): string | ReactNode {
    const text = dictionary[key] || key;

    if (!replace) {
        return text;
    }

    const names = Object.keys(replace);

    if (names.length === 0) {
        return text;
    }

    // Longest first, so `:count` is not read as `:co` followed by `unt`.
    const pattern = new RegExp(
        `:(${names
            .sort((a, b) => b.length - a.length)
            .map(escapeRegExp)
            .join('|')})`,
        'g',
    );

    const plain = names.every(
        (name) =>
            typeof replace[name] === 'string' ||
            typeof replace[name] === 'number',
    );

    if (plain) {
        // One pass, so a value that itself contains `:name` is left alone.
        return text.replace(pattern, (_, name: string) =>
            String(replace[name]),
        );
    }

    const parts: ReactNode[] = [];
    let last = 0;

    for (const match of text.matchAll(pattern)) {
        parts.push(text.slice(last, match.index));
        parts.push(
            createElement(Fragment, { key: parts.length }, replace[match[1]]),
        );
        last = match.index + match[0].length;
    }

    parts.push(text.slice(last));

    return createElement(Fragment, null, ...parts);
}
