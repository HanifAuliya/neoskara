<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Halaman situs disusun dari blok. Header dan footer juga "halaman" (satu baris masing-masing)
 * supaya memakai editor, draf/terbit, dan pratinjau yang sama.
 */
enum PageKind: string
{
    case Page = 'page';
    case Header = 'header';
    case Footer = 'footer';

    /**
     * Jenis blok yang boleh dipakai di halaman jenis ini.
     *
     * @return list<string>
     */
    public function blockTypes(): array
    {
        return match ($this) {
            self::Page => ['hero', 'section', 'products', 'campaign', 'community', 'hometown', 'story', 'gallery', 'archive', 'lookbook', 'marquee', 'newsletter', 'socials'],
            self::Header => ['announcement', 'navbar', 'marquee', 'section'],
            self::Footer => ['footer_links', 'footer_bottom', 'socials', 'section', 'newsletter', 'marquee'],
        };
    }

    public function label(): string
    {
        return __('admin.pages.kinds.'.$this->value);
    }
}
