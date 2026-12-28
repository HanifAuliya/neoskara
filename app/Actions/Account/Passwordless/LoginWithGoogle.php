<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Akun dicocokkan lewat google_id, lalu lewat email hanya bila Google menyatakan email itu
 * terverifikasi. Akun yang sudah tertaut ke akun Google lain tidak diambil alih.
 */
final class LoginWithGoogle
{
    public function __construct(private readonly LogInPasswordlessCustomer $logIn) {}

    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function handle(SocialiteUser $googleUser, bool $marketingConsent, string $ip): User
    {
        $googleId = (string) $googleUser->getId();
        $raw = method_exists($googleUser, 'getRaw') ? (array) $googleUser->getRaw() : [];
        $email = LoginCodeHasher::normalizeEmail((string) $googleUser->getEmail());

        if ($googleId === '' || $email === '' || ($raw['email_verified'] ?? false) !== true) {
            throw $this->refused();
        }

        $linked = User::query()->where('google_id', $googleId)->first();

        if ($linked === null) {
            $byEmail = User::query()->where('email', $email)->first();
            if ($byEmail !== null && $byEmail->google_id !== null) {
                throw $this->refused();
            }
        } else {
            // Email akun di toko tetap yang tercatat, walau email di Google sudah berganti.
            $email = $linked->email;
        }

        $user = $this->logIn->handle(
            email: $email,
            googleId: $googleId,
            marketingConsent: $marketingConsent,
            ip: $ip,
            name: $googleUser->getName(),
        );

        if ($user === null) {
            throw $this->refused();
        }

        return $user;
    }

    private function refused(): ValidationException
    {
        return ValidationException::withMessages(['google' => __('store.auth.google_failed')]);
    }
}
