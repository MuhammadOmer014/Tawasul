<?php

namespace App\Support;

/**
 * The social networks a profile can link out to.
 */
final class SocialPlatforms
{
    /**
     * Key => label. The key also names the icon the front end renders.
     *
     * @var array<string, string>
     */
    private const PLATFORMS = [
        'website' => 'Website',
        'linkedin' => 'LinkedIn',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'x' => 'X',
        'youtube' => 'YouTube',
        'github' => 'GitHub',
        'whatsapp' => 'WhatsApp',
        'tiktok' => 'TikTok',
        'snapchat' => 'Snapchat',
        'telegram' => 'Telegram',
        'threads' => 'Threads',
        'pinterest' => 'Pinterest',
        'behance' => 'Behance',
        'dribbble' => 'Dribbble',
        'google_review' => 'Google review',
        self::CUSTOM => 'Custom link',
    ];

    /**
     * The key for a link that is not one of the named platforms.
     *
     * It takes its name from the label the owner types instead.
     */
    public const CUSTOM = 'custom';

    /**
     * The keys a link may use.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::PLATFORMS);
    }

    /**
     * The platforms offered in a picker, in the order they are listed.
     *
     * @return array<int, array{value: string, label: string, kind: string, prefix: string|null}>
     */
    public static function options(): array
    {
        return array_map(fn (string $label, string $key): array => [
            'value' => $key,
            'label' => __($label),
            'kind' => SocialLink::kind($key),
            'prefix' => SocialLink::prefix($key),
        ], self::PLATFORMS, array_keys(self::PLATFORMS));
    }

    /**
     * Whether the key is one we offer.
     */
    public static function has(string $platform): bool
    {
        return isset(self::PLATFORMS[$platform]);
    }

    /**
     * The human readable name for a platform key.
     */
    public static function label(string $platform): string
    {
        return isset(self::PLATFORMS[$platform]) ? __(self::PLATFORMS[$platform]) : ucfirst($platform);
    }
}
