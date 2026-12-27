<?php

declare(strict_types=1);

namespace App\Enums;

enum AnalyticsPeriod: string
{
    case Today = 'hari-ini';
    case Week = '7-hari';
    case Month = '30-hari';
    case Quarter = '90-hari';
    case Year = '12-bulan';
    case Custom = 'pilih-tanggal';

    public function label(): string
    {
        return __('admin.analytics.periods.'.$this->value);
    }
}
