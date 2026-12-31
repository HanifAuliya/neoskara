<?php

declare(strict_types=1);

namespace App\Actions\Admin\Auth;

use App\Enums\AdminLoginResult;
use App\Models\User;
use App\Support\TwoFactor\TwoFactorSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login khusus admin. Akun non-admin ditolak dengan pesan yang sama seperti password salah,
 * supaya halaman ini tidak bisa dipakai menebak email mana yang terdaftar.
 *
 * Kalau admin sudah memasang 2FA, password yang benar belum membuat login: sesi hanya ditandai
 * "menunggu kode" dan admin diarahkan ke halaman kode authenticator (PLAN.md bagian 22).
 */
final class LoginAdmin
{
    public const int MAX_ATTEMPTS_PER_ACCOUNT = 5;

    public const int MAX_ATTEMPTS_PER_IP = 20;

    public const int DECAY_SECONDS = 60;

    public function __construct(private readonly TwoFactorSession $twoFactorSession) {}

    /**
     * @throws ValidationException
     */
    public function handle(string $email, #[\SensitiveParameter] string $password, string $ip): AdminLoginResult
    {
        $accountKey = 'admin-login:'.Str::lower($email).'|'.$ip;
        $ipKey = 'admin-login-ip:'.$ip;

        foreach ([$accountKey => self::MAX_ATTEMPTS_PER_ACCOUNT, $ipKey => self::MAX_ATTEMPTS_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('admin.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        $credentials = ['email' => $email, 'password' => $password, 'is_admin' => true];

        $guard = Auth::guard('web');

        if (! $guard->validate($credentials)) {
            RateLimiter::hit($accountKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['email' => __('admin.auth.failed')]);
        }

        RateLimiter::clear($accountKey);

        $user = $guard->getLastAttempted();

        if (! $user instanceof User) {
            throw ValidationException::withMessages(['email' => __('admin.auth.failed')]);
        }

        session()->regenerate();

        if ($user->hasTwoFactorEnabled()) {
            $this->twoFactorSession->startPending($user);

            return AdminLoginResult::TwoFactorRequired;
        }

        $guard->login($user);

        return AdminLoginResult::LoggedIn;
    }
}
