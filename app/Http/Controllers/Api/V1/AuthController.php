<?php

namespace App\Http\Controllers\Api\V1;

use App\Concerns\ProfileValidationRules;
use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\Profile;
use App\Models\User;
use App\Support\ReservedUsernames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Signing in and out for the mobile app. Every sign-in mints one token for
 * the device, so signing out of a phone revokes only that phone.
 */
class AuthController extends Controller
{
    use ProfileValidationRules;

    /**
     * Create an account with its first card, ready to use.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->profileRules(),
            'password' => ['required', 'string', Password::default()],
            'title' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'username' => $this->freeUsername($data['name']),
                'account_type' => AccountType::Solo,
            ]);

            $profile = $user->profiles()->create([
                'code' => Profile::generateCode(),
                'type' => 'personal',
                'name' => $data['name'],
                'title' => $data['title'] ?? null,
                'location' => $data['city'] ?? null,
                'email' => $data['email'],
            ]);

            // The app collects name, title and city up front, so the web
            // wizard has nothing left to ask: the dashboard opens at once.
            $user->forceFill(['current_profile_id' => $profile->id])->save();
            $user->completeOnboarding();

            return $user;
        });

        return $this->signedIn($user, $data['device_name'] ?? null, 201);
    }

    /**
     * Exchange an email and password for a token.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Accounts that only ever signed in with a social provider have no
        // password to check.
        if ($user === null || $user->password === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        if ($user->isBlocked() || $user->isBlockedByCompany()) {
            return response()->json([
                'message' => __('Your account has been blocked. Please contact support.'),
            ], 403);
        }

        if ($user->two_factor_confirmed_at !== null || $user->hasEmailTwoFactor()) {
            return response()->json([
                'message' => __('This account uses two-factor sign-in, which the app does not support yet. Please sign in on the website.'),
                'code' => 'two_factor_required',
            ], 403);
        }

        return $this->signedIn($user, $data['device_name'] ?? null);
    }

    /**
     * Revoke the token this request was made with.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('Signed out.')]);
    }

    /**
     * The signed-in user.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }

    /**
     * Delete the account and everything on it. Required in the app as well as
     * on the web.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if ($user->password === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => [__('The provided password is incorrect.')]]);
        }

        // Profiles and their bookings, enquiries and reviews go with the user
        // through the foreign keys, exactly as on the web.
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => __('Account deleted.')]);
    }

    private function signedIn(User $user, ?string $device, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device ?: 'mobile-app')->plainTextToken,
            'data' => new UserResource($user),
        ], $status);
    }

    /**
     * A handle from the person's name that nobody holds yet.
     */
    private function freeUsername(string $name): string
    {
        $base = Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', '')->limit(20, '')->toString();
        $base = strlen($base) >= 3 ? $base : 'card'.$base;

        $candidate = $base;

        while (ReservedUsernames::taken($candidate) || User::where('username', $candidate)->exists()) {
            $candidate = $base.random_int(10, 9999);
        }

        return $candidate;
    }

    /**
     * Email a password reset link. The answer is the same whether or not the
     * address has an account, so this cannot be used to find out who does.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        try {
            \Illuminate\Support\Facades\Password::sendResetLink(['email' => $data['email']]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'If that email has an account, a reset link is on its way.']);
    }
}
