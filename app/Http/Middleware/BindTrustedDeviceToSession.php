<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\TrustedDevices;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notes which sign-in a trusted browser is using, so that signing that one
 * device out in settings also ends its trust. Runs once per session: after
 * a sign-in, including one made by a "remember me" cookie.
 */
class BindTrustedDeviceToSession
{
    private const BOUND = 'trusted_device.bound';

    public function __construct(private readonly TrustedDevices $trusted) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $request->hasSession() && $request->hasCookie(TrustedDevices::COOKIE)) {
            $session = $request->session();

            if ($session->get(self::BOUND) !== $session->getId()) {
                $this->trusted->current($request, $user)
                    ?->forceFill(['session_key' => TrustedDevices::sessionKey($session->getId())])
                    ->save();

                $session->put(self::BOUND, $session->getId());
            }
        }

        return $next($request);
    }
}
