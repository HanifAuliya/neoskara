<?php

declare(strict_types=1);

namespace App\Enums;

enum DeviceType: string
{
    case Mobile = 'mobile';
    case Tablet = 'tablet';
    case Desktop = 'desktop';

    /** Tebakan kasar dari user agent; cukup untuk porsi perangkat, bukan untuk identifikasi. */
    public static function fromUserAgent(string $userAgent): self
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|android(?!.*mobile)/i', $userAgent) === 1) {
            return self::Tablet;
        }

        if (preg_match('/mobi|iphone|ipod|android|windows phone|blackberry|opera mini|iemobile/i', $userAgent) === 1) {
            return self::Mobile;
        }

        return self::Desktop;
    }

    public function label(): string
    {
        return __('admin.analytics.device_types.'.$this->value);
    }
}
