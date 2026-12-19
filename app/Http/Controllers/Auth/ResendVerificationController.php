<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response as InertiaResponse;

/**
 * Asking for a fresh verification link while signed out.
 *
 * Fortify's own prompt sits behind the auth middleware, which is no use to
 * someone who registered, closed the tab and never followed the link. This
 * gives them a way back without a password.
 */
class ResendVerificationController extends Controller
{
    public function create(Request $request): InertiaResponse
    {
        return inertia('auth/resend-verification', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Checked against the column rather than the MustVerifyEmail contract,
        // which the User model does not implement — see the note on the route.
        if ($user !== null && $user->email_verified_at === null) {
            $user->sendEmailVerificationNotification();
        }

        // Always the same answer, whether or not the address is registered:
        // anything else turns this into a way to find out who has an account.
        return back()->with('status', __(
            'If that address needs verifying, we have sent it a new link.',
        ));
    }
}
