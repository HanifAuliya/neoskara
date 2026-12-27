<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Penanda request pratinjau CMS. Saat aktif, header, footer, dan tema dibaca dari draf
 * (bukan versi terbit) dan blok diberi penanda untuk klik-pilih di editor. Hanya dinyalakan
 * oleh controller pratinjau di route admin.
 */
final class SitePreview
{
    private bool $active = false;

    public function enable(): void
    {
        $this->active = true;
    }

    public function active(): bool
    {
        return $this->active;
    }
}
