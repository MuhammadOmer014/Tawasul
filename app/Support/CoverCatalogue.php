<?php

namespace App\Support;

/**
 * The ready-made cover designs, offered next to uploading a cover photo.
 *
 * Only the key is stored on a profile; the design itself is a CSS
 * background, so it costs no storage and can be restyled here alone.
 */
final class CoverCatalogue
{
    /**
     * Key => CSS background.
     *
     * @var array<string, string>
     */
    private const DESIGNS = [
        'dawn' => 'linear-gradient(135deg, #fde68a 0%, #fca5a5 50%, #c4b5fd 100%)',
        'ocean' => 'linear-gradient(135deg, #0ea5e9 0%, #6366f1 100%)',
        'forest' => 'linear-gradient(135deg, #10b981 0%, #065f46 100%)',
        'sunset' => 'linear-gradient(135deg, #f97316 0%, #db2777 100%)',
        'midnight' => 'linear-gradient(135deg, #0f172a 0%, #334155 100%)',
        'lavender' => 'linear-gradient(135deg, #e9d5ff 0%, #a5b4fc 100%)',
        'mint' => 'linear-gradient(135deg, #ccfbf1 0%, #bae6fd 100%)',
        'sand' => 'linear-gradient(135deg, #fef3c7 0%, #e7e5e4 100%)',
        'rose' => 'linear-gradient(135deg, #ffe4e6 0%, #fda4af 100%)',
        'aurora' => 'linear-gradient(120deg, #22d3ee 0%, #a78bfa 50%, #f472b6 100%)',
        'graphite' => 'linear-gradient(135deg, #52525b 0%, #18181b 100%)',
        'gold' => 'linear-gradient(135deg, #fcd34d 0%, #b45309 100%)',
        'sky' => 'radial-gradient(circle at 20% 20%, #e0f2fe 0%, #7dd3fc 45%, #2563eb 100%)',
        'berry' => 'radial-gradient(circle at 80% 30%, #f0abfc 0%, #c026d3 50%, #581c87 100%)',
        'stripes' => 'repeating-linear-gradient(135deg, rgb(255 255 255 / 0.14) 0 12px, transparent 12px 24px), linear-gradient(135deg, #6366f1 0%, #0ea5e9 100%)',
        'dots' => 'radial-gradient(rgb(255 255 255 / 0.35) 1.5px, transparent 1.5px) 0 0 / 18px 18px, linear-gradient(135deg, #0f766e 0%, #14b8a6 100%)',
    ];

    /**
     * Every design, in the order offered.
     *
     * @return array<int, array{key: string, background: string}>
     */
    public static function designs(): array
    {
        return array_map(
            fn (string $key, string $background): array => ['key' => $key, 'background' => $background],
            array_keys(self::DESIGNS),
            self::DESIGNS,
        );
    }

    /**
     * The keys a profile may reference.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::DESIGNS);
    }

    /**
     * The CSS background of a design, if the key is one.
     */
    public static function background(?string $key): ?string
    {
        return $key === null ? null : (self::DESIGNS[$key] ?? null);
    }
}
