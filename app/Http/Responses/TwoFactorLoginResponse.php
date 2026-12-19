<?php

namespace App\Http\Responses;

use App\Models\User;
use App\Support\TrustedDevices;
use Laravel\Fortify\Http\Responses\TwoFactorLoginResponse as FortifyTwoFactorLoginResponse;

/**
 * Where a correct two-step code leads, as Fortify has it, plus the cookie
 * for "Trust this device" when that box was ticked.
 */
class TwoFactorLoginResponse extends FortifyTwoFactorLoginResponse
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        $response = parent::toResponse($request);
        $user = $request->user();

        if ($request->boolean('trust_device') && $user instanceof User) {
            $response->headers->setCookie(app(TrustedDevices::class)->trust($request, $user));
        }

        return $response;
    }
}
