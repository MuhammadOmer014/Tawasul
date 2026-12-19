<?php

namespace App\Support;

/**
 * The dialling codes offered on the profile step.
 */
final class PhoneCountries
{
    /**
     * ISO code => dialling code.
     *
     * @var array<string, string>
     */
    private const CODES = [
        'AE' => '+971', 'SA' => '+966', 'QA' => '+974', 'KW' => '+965',
        'BH' => '+973', 'OM' => '+968', 'JO' => '+962', 'LB' => '+961',
        'EG' => '+20', 'US' => '+1', 'GB' => '+44', 'FR' => '+33',
        'DE' => '+49', 'ES' => '+34', 'IT' => '+39', 'TR' => '+90',
        'IN' => '+91', 'PK' => '+92', 'CN' => '+86', 'JP' => '+81',
        'AU' => '+61', 'CA' => '+1', 'BR' => '+55', 'ZA' => '+27',
    ];

    /**
     * The options rendered in the country select.
     *
     * @return array<int, array{iso: string, dial: string, label: string}>
     */
    public static function options(): array
    {
        // Mapping over two arrays already yields a list.
        return array_map(
            fn (string $dial, string $iso): array => [
                'iso' => $iso,
                'dial' => $dial,
                'label' => $dial.' '.$iso,
            ],
            self::CODES,
            array_keys(self::CODES),
        );
    }

    /**
     * The ISO codes a profile may reference.
     *
     * @return array<int, string>
     */
    public static function isoCodes(): array
    {
        return array_keys(self::CODES);
    }

    /**
     * The dialling code for an ISO country, if it is one we offer.
     */
    public static function dialFor(?string $iso): ?string
    {
        return self::CODES[$iso] ?? null;
    }
}
