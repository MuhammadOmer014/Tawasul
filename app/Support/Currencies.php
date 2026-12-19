<?php

namespace App\Support;

/**
 * The currencies a price can be shown in.
 *
 * Gulf currencies first, since that is where most cards are used. Prices are
 * only displayed, never charged, so there is no exchange or rounding logic.
 */
final class Currencies
{
    public const DEFAULT = 'AED';

    public const CODES = [
        'AED', 'SAR', 'QAR', 'KWD', 'BHD', 'OMR', 'EGP', 'JOD',
        'USD', 'EUR', 'GBP', 'CHF', 'INR', 'PKR', 'TRY',
    ];
}
