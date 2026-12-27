<?php

declare(strict_types=1);

namespace App\Support\Analytics;

use DateTimeInterface;

/**
 * Pengenal pengunjung tanpa cookie, mirip Plausible: sha256 dari garam harian + IP + user agent + tanggal.
 * Garam diturunkan dari APP_KEY dan tanggal WITA, jadi berganti setiap hari: pengunjung yang sama
 * hari ini dan besok mendapat hash berbeda, dan hash tidak bisa dibalik menjadi IP tanpa APP_KEY.
 */
final class VisitorHash
{
    public function __construct(private readonly string $key) {}

    public function for(string $ip, string $userAgent, DateTimeInterface $at): string
    {
        $date = $at->format('Y-m-d');

        return hash('sha256', $this->salt($date).'|'.$ip.'|'.$userAgent.'|'.$date);
    }

    private function salt(string $date): string
    {
        return hash_hmac('sha256', 'neoskara-analytics|'.$date, $this->key);
    }
}
