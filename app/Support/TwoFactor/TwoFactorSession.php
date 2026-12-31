<?php

declare(strict_types=1);

namespace App\Support\TwoFactor;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Crypt;

/**
 * Status 2FA admin di sesi:
 * - "pending": password benar, kode authenticator belum (belum login sama sekali, Auth belum dipanggil).
 * - "passed": kode sudah benar di sesi ini. Nilainya terikat ke waktu 2FA diaktifkan, jadi setelah 2FA
 *   direset atau HP diganti, sesi lama tidak lagi dianggap lolos.
 * - "setup secret": rahasia baru yang sedang dipindai, belum disimpan ke akun sampai kodenya dikonfirmasi.
 */
final class TwoFactorSession
{
    public const int PENDING_TTL_SECONDS = 300;

    private const string PENDING = 'admin_2fa.pending';

    private const string PASSED = 'admin_2fa.passed';

    private const string SETUP_SECRET = 'admin_2fa.setup_secret';

    public function __construct(private readonly Session $session) {}

    public function startPending(User $user): void
    {
        $this->session->put(self::PENDING, ['user_id' => $user->id, 'expires_at' => now()->getTimestamp() + self::PENDING_TTL_SECONDS]);
    }

    public function pendingUser(): ?User
    {
        $pending = $this->session->get(self::PENDING);

        if (! is_array($pending) || ! is_int($pending['user_id'] ?? null) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        $user = User::query()->find($pending['user_id']);

        return $user instanceof User && $user->isAdmin() && $user->hasTwoFactorEnabled() ? $user : null;
    }

    public function clearPending(): void
    {
        $this->session->forget(self::PENDING);
    }

    public function markPassed(User $user): void
    {
        $this->session->put(self::PASSED, $this->fingerprint($user));
    }

    public function hasPassed(User $user): bool
    {
        $value = $this->session->get(self::PASSED);

        return $user->hasTwoFactorEnabled() && is_string($value) && hash_equals($this->fingerprint($user), $value);
    }

    public function putSetupSecret(#[\SensitiveParameter] string $secret): void
    {
        $this->session->put(self::SETUP_SECRET, Crypt::encryptString($secret));
    }

    public function setupSecret(): ?string
    {
        $value = $this->session->get(self::SETUP_SECRET);

        return is_string($value) ? Crypt::decryptString($value) : null;
    }

    public function forgetSetupSecret(): void
    {
        $this->session->forget(self::SETUP_SECRET);
    }

    private function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->id.'|'.$user->two_factor_confirmed_at?->getTimestamp(), (string) config('app.key'));
    }
}
