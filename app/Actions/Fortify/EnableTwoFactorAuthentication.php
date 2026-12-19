<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\EnableTwoFactorAuthentication as FortifyEnable;

/**
 * Fortify's switch-on for authenticator apps, minus one side effect: someone
 * already using email codes keeps the recovery codes they saved back then,
 * rather than having them silently replaced.
 */
class EnableTwoFactorAuthentication extends FortifyEnable
{
    /**
     * @param  mixed  $user
     * @param  bool  $force
     * @return void
     */
    public function __invoke($user, $force = false)
    {
        $kept = KeepsRecoveryCodes::forEmailUser($user);

        parent::__invoke($user, $force);

        KeepsRecoveryCodes::restore($user, $kept);
    }
}
