<?php

declare(strict_types=1);

namespace App\Actions\Account\Passwordless;

/**
 * HMAC dengan APP_KEY, bukan bcrypt: kode hanya berlaku 10 menit dan dibatasi 5 percobaan, jadi yang
 * perlu dicegah adalah membaca kode dari salinan database. Email ikut di-hash supaya hash satu baris
 * tidak bisa dipakai untuk akun lain.
 */
final class LoginCodeHasher
{
    public static function hash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
