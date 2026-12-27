<?php

declare(strict_types=1);

namespace App\Actions\Account;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginCustomer
{
    public const int MAX_ATTEMPTS_PER_ACCOUNT = 5;

    public const int MAX_ATTEMPTS_PER_IP = 20;

    public const int DECAY_SECONDS = 60;

    /**
     * Akun admin ditolak di sini (pesannya sama dengan password salah): admin hanya masuk lewat
     * /admin/login, supaya pengamanan admin (rate limit sendiri, 2FA nanti) tidak bisa dilewati.
     */
    public function handle(string $email, string $password, bool $remember, string $ip): void
    {
        $accountKey = 'login:'.Str::lower($email).'|'.$ip;
        $ipKey = 'login-ip:'.$ip;

        foreach ([$accountKey => self::MAX_ATTEMPTS_PER_ACCOUNT, $ipKey => self::MAX_ATTEMPTS_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('store.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        $credentials = ['email' => Str::lower(trim($email)), 'password' => $password, 'is_admin' => false];

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            RateLimiter::hit($accountKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['email' => __('store.auth.failed')]);
        }

        RateLimiter::clear($accountKey);
        session()->regenerate();
    }
}
