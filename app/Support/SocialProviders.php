<?php

namespace App\Support;

/**
 * The social providers configured for this install.
 */
final class SocialProviders
{
    /**
     * Key => label, in the order the sign-in sheet lists them.
     *
     * @var array<string, string>
     */
    private const PROVIDERS = [
        'google' => 'Google',
        'apple' => 'Apple',
        'facebook' => 'Facebook',
    ];

    /**
     * Every provider the sign-in sheet offers.
     *
     * All three are always listed so the sheet looks the same everywhere; a
     * provider still missing its credentials simply sends the visitor back
     * with a note rather than off to a broken consent screen.
     *
     * @return array<int, array{key: string, label: string, configured: bool}>
     */
    public static function all(): array
    {
        // Mapping over two arrays already renumbers the keys.
        return array_map(
            fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'configured' => self::isConfigured($key),
            ],
            self::PROVIDERS,
            array_keys(self::PROVIDERS),
        );
    }

    /**
     * The label shown on a provider's button.
     */
    public static function label(string $provider): ?string
    {
        return self::PROVIDERS[$provider] ?? null;
    }

    /**
     * Whether the given provider is one we offer and has been set up.
     */
    public static function isConfigured(string $provider): bool
    {
        if (! isset(self::PROVIDERS[$provider]) || blank(config("services.{$provider}.client_id"))) {
            return false;
        }

        // Blank rather than null, since an empty `KEY=` line in .env reads
        // as an empty string.
        if (filled(config("services.{$provider}.client_secret"))) {
            return true;
        }

        return $provider === 'apple' && self::canSignAppleSecret();
    }

    /**
     * Whether Apple's client secret can be signed on the spot.
     *
     * Apple's secret is a short-lived token signed with the .p8 key, which
     * the provider does itself on each sign-in when it has all three of these.
     */
    private static function canSignAppleSecret(): bool
    {
        $key = config('services.apple.private_key');

        if (blank(config('services.apple.team_id'))
            || blank(config('services.apple.key_id'))
            || ! is_string($key)
            || $key === '') {
            return false;
        }

        // The key itself, or a path to a file that is actually there: a path
        // to nowhere would otherwise be signed with as if it were the key.
        return str_contains($key, '-----BEGIN') || is_readable($key);
    }
}
