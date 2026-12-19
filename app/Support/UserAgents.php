<?php

namespace App\Support;

/**
 * Just enough of a browser's user agent to name a signed-in device:
 * "Chrome on Windows", "Safari on iPhone".
 */
final class UserAgents
{
    /**
     * @return array{browser: string|null, platform: string|null, device: 'desktop'|'phone'|'tablet'}
     */
    public static function describe(?string $agent): array
    {
        $agent ??= '';

        return [
            'browser' => self::browser($agent),
            'platform' => self::platform($agent),
            'device' => self::device($agent),
        ];
    }

    private static function browser(string $agent): ?string
    {
        // Order matters: Edge and Opera also claim to be Chrome, Chrome claims Safari.
        $browsers = [
            'Edge' => '~Edg(e|A|iOS)?/~',
            'Opera' => '~OPR/|Opera~',
            'Samsung Internet' => '~SamsungBrowser/~',
            'Firefox' => '~Firefox/|FxiOS/~',
            'Chrome' => '~Chrome/|CriOS/~',
            'Safari' => '~Safari/~',
        ];

        foreach ($browsers as $name => $pattern) {
            if (preg_match($pattern, $agent) === 1) {
                return $name;
            }
        }

        return null;
    }

    private static function platform(string $agent): ?string
    {
        $platforms = [
            'iPhone' => '~iPhone~',
            'iPad' => '~iPad~',
            'Android' => '~Android~',
            'Windows' => '~Windows~',
            'macOS' => '~Macintosh|Mac OS X~',
            'ChromeOS' => '~CrOS~',
            'Linux' => '~Linux~',
        ];

        foreach ($platforms as $name => $pattern) {
            if (preg_match($pattern, $agent) === 1) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return 'desktop'|'phone'|'tablet'
     */
    private static function device(string $agent): string
    {
        if (preg_match('~iPad|Tablet|Android(?!.*Mobile)~', $agent) === 1) {
            return 'tablet';
        }

        return preg_match('~Mobile|iPhone|Android~', $agent) === 1 ? 'phone' : 'desktop';
    }
}
