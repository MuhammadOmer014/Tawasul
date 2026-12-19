<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use App\Models\User;
use App\Models\TrustedDevice;
use App\Support\TrustedDevices;
use App\Support\UserAgents;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'canManagePasskeys' => Features::canManagePasskeys(),
            'passkeys' => Features::canManagePasskeys()
                ? $request->user('web')
                    ->passkeys()
                    ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                    ->latest()
                    ->get()
                    ->map(fn ($passkey) => [
                        'id' => $passkey->id,
                        'name' => $passkey->name,
                        'authenticator' => $passkey->authenticator,
                        'created_at_diff' => $passkey->created_at->diffForHumans(),
                        'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all()
                : [],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'passwordChangedAt' => ($request->user('web')->password_changed_at ?? $request->user('web')->created_at)?->toIso8601String(),
            'hasPassword' => $request->user('web')->password !== null,
            'sessions' => $this->sessions($request),
            'emailTwoFactorEnabled' => $request->user('web')->hasEmailTwoFactor(),
            'email' => $request->user('web')->email,
            'trustedDevices' => $this->trustedDevices($request),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $request->user('web')->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/security', $props);
    }

    /**
     * Turn on sign-in codes by email. The address is already verified (the
     * route needs it), so there is nothing more to prove first.
     */
    public function enableEmailTwoFactor(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse
    {
        $user = $request->user('web');

        if (! $user->hasEmailTwoFactor()) {
            $user->forceFill(['two_factor_email_enabled_at' => now()])->save();
        }

        // A way back in if the inbox is lost. App users already have them.
        if ($user->two_factor_recovery_codes === null) {
            $generate($user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sign-in codes by email are on.')]);

        return back();
    }

    public function disableEmailTwoFactor(Request $request, TrustedDevices $trusted): RedirectResponse
    {
        $user = $request->user('web');

        // The codes go with the last method switched off; an app (even one
        // still being set up) keeps them.
        $user->forceFill(['two_factor_email_enabled_at' => null] + ($user->two_factor_secret === null ? [
            'two_factor_recovery_codes' => null,
        ] : []))->save();

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            $trusted->forgetAll($user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sign-in codes by email are off.')]);

        return back();
    }

    /**
     * Stop trusting one browser: it will be asked for a code next time.
     */
    public function destroyTrustedDevice(Request $request, int $device): RedirectResponse
    {
        $request->user('web')->trustedDevices()->whereKey($device)->firstOrFail()->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('That device will be asked for a code again.')]);

        return back();
    }

    public function destroyTrustedDevices(Request $request, TrustedDevices $trusted): RedirectResponse
    {
        $trusted->forgetAll($request->user('web'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Every device will be asked for a code again.')]);

        return back();
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user('web')->update([
            'password' => $request->password,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }

    /**
     * Sign one other browser or device out.
     */
    public function destroySession(Request $request, string $key): RedirectResponse
    {
        $user = $request->user('web');

        $id = $this->sessionRows($user)
            ->pluck('id')
            ->first(fn (string $id): bool => hash_equals($this->key($id), $key));

        abort_if($id === null, 404);
        abort_if($id === $request->session()->getId(), 422, __('This is the device you are using.'));

        DB::table($this->sessionTable())->where('id', $id)->delete();
        $this->forgetRememberedDevices($user);

        // Nor may it skip the two-step code when it comes back.
        $user->trustedDevices()->where('session_key', $key)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Signed out of that device.')]);

        return back();
    }

    /**
     * Sign every other browser and device out.
     */
    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $user = $request->user('web');

        DB::table($this->sessionTable())
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $this->forgetRememberedDevices($user);

        // Nor may they skip the two-step code when they come back.
        $user->trustedDevices()
            ->whereKeyNot(app(TrustedDevices::class)->current($request, $user)->id ?? 0)
            ->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Signed out of all other devices.')]);

        return back();
    }

    /**
     * Where this account is signed in, the current device first. Only the
     * database session driver keeps this list.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        $current = $request->session()->getId();

        return $this->sessionRows($request->user('web'))
            ->map(fn (object $row): array => [
                'key' => $this->key($row->id),
                ...UserAgents::describe($row->user_agent),
                'ipAddress' => $row->ip_address,
                'current' => $row->id === $current,
                'lastActive' => Carbon::createFromTimestamp($row->last_activity)->diffForHumans(),
            ])
            ->sortByDesc('current')
            ->values()
            ->all();
    }

    /**
     * @return \Illuminate\Support\Collection<int, \stdClass> rows of id, ip_address, user_agent and last_activity
     */
    private function sessionRows(User $user): \Illuminate\Support\Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::table($this->sessionTable())
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);
    }

    private function sessionTable(): string
    {
        return (string) config('session.table', 'sessions');
    }

    /**
     * The page never sees a real session id, which would be enough to take
     * the session over; it gets a one-way key instead.
     */
    /**
     * The browsers allowed to skip the code, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function trustedDevices(Request $request): array
    {
        $user = $request->user('web');
        $current = app(TrustedDevices::class)->current($request, $user)?->id;

        return $user->trustedDevices()
            ->where('expires_at', '>', now())
            ->latest()
            ->get()
            ->map(fn (TrustedDevice $device): array => [
                'id' => $device->id,
                ...UserAgents::describe($device->user_agent),
                'ipAddress' => $device->ip_address,
                'isCurrent' => $device->id === $current,
                'lastUsedAt' => $device->last_used_at?->toIso8601String(),
                'expiresAt' => $device->expires_at->toIso8601String(),
            ])
            ->all();
    }

    private function key(string $id): string
    {
        return TrustedDevices::sessionKey($id);
    }

    /**
     * A device signed out with "remember me" ticked would come straight back
     * in on its cookie; a new remember token makes that cookie worthless.
     */
    private function forgetRememberedDevices(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();
    }
}
