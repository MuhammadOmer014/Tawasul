<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\EmailTwoFactorCode;
use Illuminate\Support\Facades\Cache;

/**
 * Six-digit sign-in codes sent by email, for two-step verification without an
 * authenticator app. One live code per user: sending again replaces it, the
 * right code works once, and five wrong guesses throw it away.
 */
class EmailTwoFactorCodes
{
    public const MINUTES = 10;

    private const ATTEMPTS = 5;

    public function send(User $user): void
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->key($user), [
            'hash' => $this->hash($code),
            'attempts' => 0,
        ], now()->addMinutes(self::MINUTES));

        $user->notify(new EmailTwoFactorCode($code, self::MINUTES));
    }

    public function verify(User $user, string $code): bool
    {
        /** @var array{hash: string, attempts: int}|null $stored */
        $stored = Cache::get($this->key($user));

        if ($stored === null) {
            return false;
        }

        if (hash_equals($stored['hash'], $this->hash(trim($code)))) {
            Cache::forget($this->key($user));

            return true;
        }

        if (++$stored['attempts'] >= self::ATTEMPTS) {
            Cache::forget($this->key($user));
        } else {
            Cache::put($this->key($user), $stored, now()->addMinutes(self::MINUTES));
        }

        return false;
    }

    public function forget(User $user): void
    {
        Cache::forget($this->key($user));
    }

    private function key(User $user): string
    {
        return 'two-factor-email:'.$user->getKey();
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
