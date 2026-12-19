<?php

namespace App\Enums;

/**
 * Where a card stands in its life.
 *
 * Derived from the card's timestamps rather than stored, so there is one
 * source of truth and no column to drift out of step with them.
 */
enum CardStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Blocked = 'blocked';

    /**
     * The human readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Active => __('Active'),
            self::Blocked => __('Blocked'),
        };
    }

    /**
     * Every status, for a filter control.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
        ], self::cases());
    }
}
