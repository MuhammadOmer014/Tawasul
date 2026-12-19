<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\KnownDevices;
use Illuminate\Auth\Events\Login;

/**
 * Every real sign-in (password, code, passkey, Google or Apple) checks
 * whether the browser is one the account knows. Coming back on a "remember
 * me" cookie is not a sign-in and does not get here.
 */
class NoteSignInDevice
{
    public function __construct(private readonly KnownDevices $devices) {}

    public function handle(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user instanceof User || ! app()->bound('request')) {
            return;
        }

        $this->devices->signedIn(request(), $event->user);
    }
}
