<?php

namespace App\Support;

/**
 * Turning a written address into somewhere a phone can open.
 *
 * Both providers are offered rather than one guessed at: an address is typed
 * by the card's owner, but the map that opens should suit whoever tapped it.
 */
final class MapLinks
{
    /**
     * The Google Maps search for an address.
     */
    public static function google(string $address): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(self::tidy($address));
    }

    /**
     * The Apple Maps search for an address.
     */
    public static function apple(string $address): string
    {
        return 'https://maps.apple.com/?q='.rawurlencode(self::tidy($address));
    }

    /**
     * Both links for an address, or null if there is nothing to look up.
     *
     * @return array{google: string, apple: string}|null
     */
    public static function for(?string $address): ?array
    {
        if ($address === null || self::tidy($address) === '') {
            return null;
        }

        return [
            'google' => self::google($address),
            'apple' => self::apple($address),
        ];
    }

    /**
     * Directions to a place, from wherever the visitor is now, plus a map to
     * show it on. Null when there is nowhere to go.
     *
     * Neither provider is given a starting point, so each starts the route
     * from the phone's own location. An exact pin wins over the written
     * address, which may only name a city.
     *
     * @return array{google: string, apple: string, embed: string, pinned: bool}|null
     */
    public static function directions(?string $address, ?float $latitude, ?float $longitude): ?array
    {
        $pinned = $latitude !== null && $longitude !== null;

        if ($pinned) {
            $place = sprintf('%.7F,%.7F', $latitude, $longitude);
        } elseif ($address !== null && self::tidy($address) !== '') {
            $place = self::tidy($address);
        } else {
            return null;
        }

        return [
            'google' => 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($place),
            'apple' => 'https://maps.apple.com/?daddr='.rawurlencode($place),
            // The keyless embed: a real map with a marker, no account needed.
            'embed' => 'https://maps.google.com/maps?q='.rawurlencode($place).'&z='.($pinned ? 16 : 11).'&output=embed',
            'pinned' => $pinned,
        ];
    }

    /**
     * Collapse the line breaks a multi-line address carries.
     *
     * Both providers want one line; a raw newline would end the query string
     * early on some clients.
     */
    private static function tidy(string $address): string
    {
        return trim(preg_replace('/\s+/u', ' ', $address) ?? $address);
    }
}
