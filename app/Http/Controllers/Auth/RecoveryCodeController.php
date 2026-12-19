<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController as FortifyRecoveryCodeController;

/**
 * Fortify's recovery codes, shown to email-code users too: Fortify only
 * hands them over when an authenticator app is set up.
 */
class RecoveryCodeController extends FortifyRecoveryCodeController
{
    /**
     * @return JsonResponse|array<int, string>
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user instanceof User
            || ! $user->two_factor_recovery_codes
            || (! $user->two_factor_secret && ! $user->hasEmailTwoFactor())) {
            return [];
        }

        return response()->json(json_decode(Fortify::currentEncrypter()->decrypt(
            $user->two_factor_recovery_codes
        ), true));
    }
}
