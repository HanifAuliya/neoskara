<?php

declare(strict_types=1);

namespace App\Support\TwoFactor;

use Illuminate\Support\Str;

/**
 * Kode cadangan sekali pakai untuk masuk kalau HP hilang. Yang disimpan hanya HMAC-nya (kunci APP_KEY),
 * jadi isi database saja tidak cukup untuk memakai kode.
 */
final class RecoveryCodes
{
    public const int COUNT = 8;

    /** Tanpa 0/O, 1/I/L supaya mudah disalin dari kertas. */
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** @return list<string> kode polos, mis. "K7QX-M2PA-9RTD", hanya ditampilkan sekali */
    public function generate(): array
    {
        $codes = [];

        while (count($codes) < self::COUNT) {
            $raw = '';
            for ($i = 0; $i < 12; $i++) {
                $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $codes[] = implode('-', str_split($raw, 4));
        }

        return $codes;
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    public function hashAll(array $codes): array
    {
        return array_map($this->hash(...), $codes);
    }

    public function hash(#[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $this->normalize($code), $this->key());
    }

    /**
     * Mengembalikan daftar hash tanpa kode yang dipakai, atau null kalau kode tidak cocok.
     *
     * @param  list<string>  $hashes
     * @return list<string>|null
     */
    public function consume(array $hashes, #[\SensitiveParameter] string $code): ?array
    {
        $normalized = $this->normalize($code);

        if (strlen($normalized) !== 12) {
            return null;
        }

        $candidate = $this->hash($normalized);

        foreach ($hashes as $index => $hash) {
            if (hash_equals($hash, $candidate)) {
                unset($hashes[$index]);

                return array_values($hashes);
            }
        }

        return null;
    }

    public function looksLikeRecoveryCode(string $code): bool
    {
        return strlen($this->normalize($code)) === 12;
    }

    private function normalize(string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    private function key(): string
    {
        return (string) config('app.key');
    }
}
