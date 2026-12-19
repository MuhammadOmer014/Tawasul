import { locale, t } from '@/lib/i18n';

/**
 * A price as the visitor's language writes it: "AED 120.00", "120,00 €".
 * Prices are sent as decimal strings, so nothing here does arithmetic beyond
 * what formatting needs.
 */
export function formatPrice(
    amount: string | number | null,
    currency: string | null,
): string | null {
    if (amount === null || currency === null) {
        return null;
    }

    const value = typeof amount === 'number' ? amount : Number(amount);

    try {
        return new Intl.NumberFormat(locale(), {
            style: 'currency',
            currency,
            minimumFractionDigits: Number.isInteger(value) ? 0 : 2,
            maximumFractionDigits: 2,
        }).format(value);
    } catch {
        return `${currency} ${value.toFixed(2)}`;
    }
}

/** "45 min", "1 h 30 min". */
export function formatDuration(minutes: number | null): string | null {
    if (minutes === null) {
        return null;
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return t(':count min', { count: rest });
    }

    return rest === 0
        ? t(':count h', { count: hours })
        : t(':hours h :minutes min', { hours, minutes: rest });
}
