<?php

declare(strict_types=1);

namespace App\Support\TwoFactor;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * Kode 6 digit dari aplikasi authenticator (TOTP, RFC 6238: SHA1, 30 detik), dipakai Google Authenticator,
 * Microsoft Authenticator, Authy, 2FAS, dll. Tidak butuh email, SMS, atau internet di HP.
 */
final class Totp
{
    /** Kode satu langkah sebelum/sesudah juga diterima, supaya jam HP yang selisih ±30 detik tetap bisa. */
    private const int WINDOW = 1;

    public function __construct(private readonly Google2FA $engine = new Google2FA) {}

    public function generateSecret(): string
    {
        // 32 karakter base32 = 160 bit, sesuai rekomendasi RFC 4226.
        return $this->engine->generateSecretKey(32);
    }

    public function otpauthUrl(string $issuer, string $account, #[\SensitiveParameter] string $secret): string
    {
        return $this->engine->getQRCodeUrl($issuer, $account, $secret);
    }

    /** QR dibuat di server sebagai SVG: rahasia tidak pernah dikirim ke layanan QR pihak ketiga. */
    public function qrCodeSvg(string $otpauthUrl): string
    {
        $renderer = new ImageRenderer(new RendererStyle(200, 2), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($otpauthUrl);
    }

    /**
     * Mengembalikan langkah waktu kode yang cocok, atau null. Kode dengan langkah ≤ $lastStep ditolak
     * supaya kode yang sudah pernah dipakai (mis. terlihat orang lain) tidak bisa dipakai ulang.
     */
    public function verify(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code, ?int $lastStep = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }

        $step = $this->engine->verifyKeyNewer($secret, $code, $lastStep ?? 0, self::WINDOW);

        return is_int($step) ? $step : null;
    }

    /** Untuk test: kode yang berlaku sekarang. */
    public function currentCode(#[\SensitiveParameter] string $secret): string
    {
        return $this->engine->getCurrentOtp($secret);
    }
}
