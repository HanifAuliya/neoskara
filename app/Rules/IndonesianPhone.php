<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor HP Indonesia (untuk kurir): 08xx, 628xx, atau +628xx, total 10–13 digit dalam format 08.
 * Spasi, titik, tanda hubung, dan kurung boleh ada; disimpan dalam bentuk 08xxxxxxxxxx.
 */
final class IndonesianPhone implements ValidationRule
{
    private const string PATTERN = '/^08[1-9]\d{7,10}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, self::normalize($value)) !== 1) {
            $fail(__('store.address.phone_invalid'));
        }
    }

    public static function normalize(string $phone): string
    {
        $phone = (string) preg_replace('/[\s.\-()]/', '', trim($phone));

        if (str_starts_with($phone, '+62')) {
            return '0'.substr($phone, 3);
        }
        if (str_starts_with($phone, '62')) {
            return '0'.substr($phone, 2);
        }

        return $phone;
    }
}
