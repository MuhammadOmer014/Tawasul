<?php

namespace App\Actions\Fortify;

use App\Models\User;

/**
 * Recovery codes are shared by both kinds of two-step verification, while
 * Fortify treats them as the app's alone. This holds on to them across its
 * app actions for anyone who still has email codes on.
 */
final class KeepsRecoveryCodes
{
    public static function forEmailUser(mixed $user): ?string
    {
        return $user instanceof User && $user->hasEmailTwoFactor()
            ? $user->two_factor_recovery_codes
            : null;
    }

    public static function restore(mixed $user, ?string $codes): void
    {
        if ($user instanceof User && $codes !== null && $user->two_factor_recovery_codes !== $codes) {
            $user->forceFill(['two_factor_recovery_codes' => $codes])->save();
        }
    }
}
