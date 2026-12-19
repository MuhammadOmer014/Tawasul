<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\CompanyMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Response as InertiaResponse;

/**
 * The page a teammate's setup link opens: they choose a password, and go on
 * to build their card, already part of the company.
 */
class TeamInviteController extends Controller
{
    use PasswordValidationRules;

    public function show(string $token): InertiaResponse
    {
        $member = CompanyMember::forInvite($token)?->load(['user', 'company']);

        return inertia('auth/team-invite', [
            'invite' => $member === null ? null : [
                'company' => $member->company->name,
                'companyLogoUrl' => $member->company->logoUrl(),
                'name' => $member->user->name,
                'email' => $member->user->email,
                'jobTitle' => $member->job_title,
            ],
            'token' => $token,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $member = CompanyMember::forInvite($token);

        abort_if($member === null, 404, __('This setup link has expired. Ask your company for a new one.'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => $this->passwordRules(),
        ]);

        $user = $member->user;

        DB::transaction(function () use ($member, $user, $validated): void {
            $user->forceFill([
                'name' => $validated['name'],
                'password' => $validated['password'],
                // The link arrived at this address, which proves it.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            $member->forceFill([
                'joined_at' => now(),
                'invite_token' => null,
                'invite_expires_at' => null,
            ])->save();
        });

        // Whoever was signed in on this browser gives way to the new teammate.
        Auth::guard('web')->logout();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
