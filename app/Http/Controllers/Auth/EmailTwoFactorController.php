<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EmailTwoFactorCodes;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

/**
 * The second step of signing in for someone who chose codes by email: the
 * password was right (Fortify left their id in the session), now the code.
 */
class EmailTwoFactorController extends Controller
{
    public function __construct(
        private readonly StatefulGuard $guard,
        private readonly EmailTwoFactorCodes $codes,
    ) {}

    /**
     * Mail a fresh code: the first one went missing, or they would rather
     * use email than their authenticator app this time.
     */
    public function send(TwoFactorLoginRequest $request): RedirectResponse
    {
        $user = $this->challengedUser($request);

        $this->codes->send($user);

        return back()->with('two-factor-email-sent', true);
    }

    public function store(TwoFactorLoginRequest $request): TwoFactorLoginResponse
    {
        $user = $this->challengedUser($request);

        $request->validate(['email_code' => ['required', 'string', 'max:12']]);

        if (! $this->codes->verify($user, (string) $request->string('email_code'))) {
            event(new TwoFactorAuthenticationFailed($user));

            throw ValidationException::withMessages([
                'email_code' => __('That code is wrong or has expired.'),
            ]);
        }

        event(new ValidTwoFactorAuthenticationCodeProvided($user));

        $this->guard->login($user, $request->remember());
        $request->session()->forget('login.id');
        $request->session()->regenerate();

        return app(TwoFactorLoginResponse::class);
    }

    /**
     * Whoever passed the password step, as long as email codes are on for
     * them: nobody else gets a code mailed or checked here.
     */
    private function challengedUser(TwoFactorLoginRequest $request): User
    {
        if (! $request->session()->has('login.id')) {
            throw new HttpResponseException(redirect()->route('login'));
        }

        $user = $request->challengedUser();

        abort_unless($user instanceof User && $user->hasEmailTwoFactor(), 404);

        return $user;
    }
}
