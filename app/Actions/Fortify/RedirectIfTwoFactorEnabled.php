<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Support\EmailTwoFactorCodes;
use App\Support\TrustedDevices;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

/**
 * Fortify's two-factor step, plus codes by email: after the password checks
 * out, someone with an authenticator app is asked for its code as before;
 * someone with only email codes is mailed one and asked for that.
 */
class RedirectIfTwoFactorEnabled extends RedirectIfTwoFactorAuthenticatable
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  callable  $next
     * @return mixed
     */
    public function handle($request, $next)
    {
        $user = $this->validateCredentials($request);

        if (! $user instanceof User) {
            return $next($request);
        }

        // A browser they trusted after an earlier code: the password will do.
        if (($user->hasEnabledTwoFactorAuthentication() || $user->hasEmailTwoFactor())
            && app(TrustedDevices::class)->recognises($request, $user)) {
            return $next($request);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return $this->twoFactorChallengeResponse($request, $user);
        }

        if ($user->hasEmailTwoFactor()) {
            app(EmailTwoFactorCodes::class)->send($user);
            $request->session()->flash('two-factor-email-sent', true);

            return $this->twoFactorChallengeResponse($request, $user);
        }

        return $next($request);
    }
}
