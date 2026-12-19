<?php

namespace App\Support;

/**
 * The ready-made avatars and background colours offered during onboarding.
 *
 * Artwork is rendered by DiceBear's public API. Only the style and seed are
 * stored, never a full URL, so the images can be self-hosted later by changing
 * `url()` alone.
 */
final class AvatarCatalogue
{
    private const ENDPOINT = 'https://api.dicebear.com/7.x';

    /**
     * Tab label => DiceBear style.
     *
     * @var array<string, string>
     */
    private const STYLES = [
        'Professional' => 'personas',
        'Creative' => 'notionists',
        'Robot' => 'bottts',
        'Pixel' => 'pixel-art',
        'Abstract' => 'micah',
        'Illustrated' => 'lorelei',
    ];

    /**
     * The seeds rendered in every style, giving ten avatars per tab.
     *
     * @var array<int, string>
     */
    private const SEEDS = [
        'Amira', 'Yusuf', 'Layla', 'Omar', 'Nadia',
        'Karim', 'Hana', 'Rami', 'Salma', 'Tariq',
    ];

    /**
     * Soft background colours, safe behind any avatar.
     *
     * @var array<int, string>
     */
    private const BACKGROUNDS = [
        '#f8fafc', '#f1f5f9', '#e2e8f0', '#cbd5e1',
        '#f0f9ff', '#e0f2fe', '#bae6fd', '#dbeafe',
        '#e0e7ff', '#ede9fe', '#f3e8ff', '#fae8ff',
        '#fce7f3', '#ffe4e6', '#ffe4e6', '#fee2e2',
        '#ffedd5', '#fef3c7', '#fef9c3', '#ecfccb',
        '#dcfce7', '#d1fae5', '#ccfbf1', '#cffafe',
    ];

    /**
     * The full gallery, grouped by tab.
     *
     * @return array<int, array{label: string, style: string, avatars: array<int, array{seed: string, url: string}>}>
     */
    public static function gallery(): array
    {
        // Mapping over two arrays already yields a list.
        return array_map(
            fn (string $style, string $label): array => [
                'label' => __($label),
                'style' => $style,
                'avatars' => array_map(
                    fn (string $seed): array => [
                        'seed' => $seed,
                        'url' => self::url($style, $seed),
                    ],
                    self::SEEDS,
                ),
            ],
            self::STYLES,
            array_keys(self::STYLES),
        );
    }

    /**
     * The colours offered behind the avatar.
     *
     * @return array<int, string>
     */
    public static function backgrounds(): array
    {
        return self::BACKGROUNDS;
    }

    /**
     * Where a given avatar's artwork lives.
     */
    public static function url(string $style, string $seed): string
    {
        return self::ENDPOINT.'/'.$style.'/svg?seed='.rawurlencode($seed);
    }

    /**
     * The styles a profile may reference.
     *
     * @return array<int, string>
     */
    public static function styles(): array
    {
        return array_values(self::STYLES);
    }

    /**
     * The seeds a profile may reference.
     *
     * @return array<int, string>
     */
    public static function seeds(): array
    {
        return self::SEEDS;
    }
}
