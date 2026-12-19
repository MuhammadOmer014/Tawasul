<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\TrustedDevices;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication as FortifyDisable;

/**
 * Fortify's switch-off for authenticator apps, except that recovery codes
 * stay when email codes are still on: they belong to the account's two-step
 * verification as a whole, not to the app.
 */
class DisableTwoFactorAuthentication extends FortifyDisable
{
    /**
     * @param  mixed  $user
     * @return void
     */
    public function __invoke($user)
    {
        $kept = KeepsRecoveryCodes::forEmailUser($user);

        parent::__invoke($user);

        KeepsRecoveryCodes::restore($user, $kept);

        // Nothing left to skip: trusted browsers lose their pass for good.
        if ($user instanceof User && ! $user->hasEmailTwoFactor()) {
            app(TrustedDevices::class)->forgetAll($user);
        }
    }
}
