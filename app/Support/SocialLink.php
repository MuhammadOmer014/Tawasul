<?php

namespace App\Support;

/**
 * Turns what an owner types for a platform into the link it stands for.
 *
 * Nobody knows their Instagram address by heart, but everyone knows their
 * username. Each platform asks for what people know (a username, a phone
 * number) and a pasted link to the same platform is taken as it is.
 */
final class SocialLink
{
    public const USERNAME = 'username';

    public const PHONE = 'phone';

    public const URL = 'url';

    /**
     * Platform => what goes before the username, and the sites whose links
     * are accepted in its place.
     *
     * @var array<string, array{prefix: string, hosts: array<int, string>}>
     */
    private const USERNAMES = [
        'linkedin' => ['prefix' => 'linkedin.com/in/', 'hosts' => ['linkedin.com', 'lnkd.in']],
        'instagram' => ['prefix' => 'instagram.com/', 'hosts' => ['instagram.com', 'instagr.am']],
        'facebook' => ['prefix' => 'facebook.com/', 'hosts' => ['facebook.com', 'fb.com', 'fb.me', 'm.me']],
        'x' => ['prefix' => 'x.com/', 'hosts' => ['x.com', 'twitter.com']],
        'youtube' => ['prefix' => 'youtube.com/@', 'hosts' => ['youtube.com', 'youtu.be']],
        'github' => ['prefix' => 'github.com/', 'hosts' => ['github.com']],
        'tiktok' => ['prefix' => 'tiktok.com/@', 'hosts' => ['tiktok.com']],
        'snapchat' => ['prefix' => 'snapchat.com/add/', 'hosts' => ['snapchat.com']],
        'telegram' => ['prefix' => 't.me/', 'hosts' => ['t.me', 'telegram.me']],
        'threads' => ['prefix' => 'threads.com/@', 'hosts' => ['threads.com', 'threads.net']],
        'pinterest' => ['prefix' => 'pinterest.com/', 'hosts' => ['pinterest.com', 'pin.it', 'pinterest.de', 'pinterest.co.uk', 'pinterest.fr', 'pinterest.es', 'pinterest.it', 'pinterest.ca']],
        'behance' => ['prefix' => 'behance.net/', 'hosts' => ['behance.net']],
        'dribbble' => ['prefix' => 'dribbble.com/', 'hosts' => ['dribbble.com']],
    ];

    private const WHATSAPP_HOSTS = ['wa.me', 'whatsapp.com'];

    /**
     * What the platform asks for.
     */
    public static function kind(string $platform): string
    {
        return match (true) {
            isset(self::USERNAMES[$platform]) => self::USERNAME,
            $platform === 'whatsapp' => self::PHONE,
            default => self::URL,
        };
    }

    /**
     * The fixed part of the address, shown in front of the username.
     */
    public static function prefix(string $platform): ?string
    {
        return self::USERNAMES[$platform]['prefix'] ?? null;
    }

    /**
     * The link for what was typed, or null when it cannot be made into one.
     *
     * @param  string|null  $country  ISO code for a phone number typed without its dialling code
     */
    public static function from(string $platform, string $input, ?string $country = null): ?string
    {
        $input = trim($input);

        return match (self::kind($platform)) {
            self::USERNAME => self::fromUsername($platform, $input),
            self::PHONE => self::fromPhone($input, $country),
            default => self::web($input),
        };
    }

    /**
     * What to tell someone whose input could not be used.
     */
    public static function error(string $platform): string
    {
        return match (self::kind($platform)) {
            self::USERNAME => __('Enter your :platform username, or paste a link from :platform.', [
                'platform' => SocialPlatforms::label($platform),
            ]),
            self::PHONE => __('Enter your WhatsApp number, with the right country code.'),
            default => __('Enter a web address, like https://example.com.'),
        };
    }

    private static function fromUsername(string $platform, string $input): ?string
    {
        if (str_contains($input, '/')) {
            return self::on(self::USERNAMES[$platform]['hosts'], $input);
        }

        $username = ltrim($input, '@');

        // Letters in any script, as LinkedIn allows them, and the few marks
        // the platforms use between them.
        if (preg_match('/^[\pL\pM\pN._-]{1,100}$/u', $username) !== 1 || trim($username, '.') === '') {
            return null;
        }

        return 'https://'.self::USERNAMES[$platform]['prefix'].rawurlencode($username);
    }

    private static function fromPhone(string $input, ?string $country): ?string
    {
        if (str_contains($input, '/') && preg_match('/\pL/u', $input) === 1) {
            return self::on(self::WHATSAPP_HOSTS, $input);
        }

        // "+49 (0)151" writes the number both ways at once.
        $number = str_replace('(0)', '', $input);

        if (preg_match('/^\+?[\d\s().\/-]+$/', $number) !== 1) {
            return null;
        }

        $international = str_starts_with($number, '+');
        $digits = (string) preg_replace('/\D/', '', $number);

        if (! $international && str_starts_with($digits, '00')) {
            $international = true;
            $digits = substr($digits, 2);
        }

        if (! $international) {
            $dial = ltrim((string) PhoneCountries::dialFor($country), '+');

            if ($dial === '') {
                return null;
            }

            // Long enough to hold the dialling code already: the plus was
            // left off. Brazilian numbers reach eleven digits without it.
            $complete = str_starts_with($digits, $dial) && strlen($digits) >= ($country === 'BR' ? 12 : 11);

            $digits = $complete ? $digits : $dial.ltrim($digits, '0');
        }

        // A full number is never longer than fifteen digits, nor starts at zero.
        return preg_match('/^[1-9]\d{7,14}$/', $digits) === 1 ? 'https://wa.me/'.$digits : null;
    }

    /**
     * A pasted link, as long as it leads somewhere on one of the sites.
     *
     * @param  array<int, string>  $hosts
     */
    private static function on(array $hosts, string $input): ?string
    {
        $url = self::web($input);

        if ($url === null) {
            return null;
        }

        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $query = (string) parse_url($url, PHP_URL_QUERY);

        if ($path === '' && $query === '') {
            return null;
        }

        foreach ($hosts as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * A web address, with https:// added when it was left off.
     */
    private static function web(string $input): ?string
    {
        $url = preg_match('#^[a-z][a-z0-9+.-]*://#i', $input) === 1 ? $input : 'https://'.$input;

        $valid = validator(['url' => $url], ['url' => ['url:http,https', 'max:2048']])->passes();

        // Without a dot it is a word, not a site.
        return $valid && str_contains((string) parse_url($url, PHP_URL_HOST), '.') ? $url : null;
    }
}
