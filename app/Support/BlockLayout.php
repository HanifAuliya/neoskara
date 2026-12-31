<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengaturan tata letak & warna blok dari CMS. Admin hanya memilih preset; setiap preset dipetakan ke kelas
 * Tailwind yang ditulis lengkap di sini (supaya ikut ter-build). Satu-satunya nilai bebas adalah warna hex,
 * yang divalidasi ketat (#rrggbb) sebelum masuk atribut style.
 * Nilai `auto` = tampilan bawaan blok itu, jadi blok lama tidak berubah sebelum diatur.
 */
final class BlockLayout
{
    public const string HEX = '/^#[0-9a-fA-F]{6}$/';

    public const array OPTIONS = [
        'media_position' => ['left', 'right', 'top', 'bottom', 'background'],
        'align' => ['auto', 'left', 'center', 'right'],
        'width' => ['auto', 'contained', 'narrow', 'full'],
        'spacing' => ['auto', 'none', 'sm', 'md', 'lg', 'xl'],
        'background' => ['auto', 'surface', 'raised', 'deep', 'black', 'white', 'ember', 'navy', 'accent', 'ink', 'transparent', 'custom'],
        'text_color' => ['auto', 'ink', 'muted', 'accent', 'flame', 'surface', 'on-accent', 'custom'],
        'title_size' => ['auto', 'sm', 'md', 'lg', 'xl'],
        'columns_layout' => ['equal', 'wide-left', 'wide-right', 'first-wide'],
        'valign' => ['top', 'center', 'bottom'],
        'gap' => ['sm', 'md', 'lg'],
        'border' => ['none', 'top', 'bottom', 'both'],
        'logo_position' => ['left', 'center'],
        'menu_position' => ['right', 'center', 'left'],
        'sticky' => ['yes', 'no'],
        'transparent' => ['no', 'yes'],
        'logo_size' => ['sm', 'md', 'lg'],
    ];

    /** Pengaturan warna yang berlaku di semua blok. */
    private const array COLORS = ['background', 'background_custom', 'text_color', 'text_custom'];

    /** Pengaturan yang berlaku untuk setiap jenis blok. */
    public const array SUPPORTS = [
        'hero' => ['media_position', 'align', 'width', 'spacing', 'title_size'],
        'marquee' => ['spacing', 'border'],
        'products' => ['align', 'width', 'spacing', 'title_size'],
        'campaign' => ['media_position', 'align', 'width', 'spacing', 'title_size'],
        'community' => ['media_position', 'align', 'width', 'spacing', 'title_size'],
        'hometown' => ['align', 'width', 'spacing', 'title_size'],
        'newsletter' => ['align', 'width', 'spacing', 'title_size', 'border'],
        'story' => ['align', 'width', 'spacing', 'title_size'],
        'gallery' => ['align', 'width', 'spacing', 'title_size', 'border'],
        'archive' => ['media_position', 'width', 'spacing', 'title_size', 'border'],
        'lookbook' => ['width', 'spacing', 'title_size', 'border'],
        'socials' => ['align', 'spacing', 'border'],
        'section' => ['align', 'width', 'spacing', 'columns_layout', 'valign', 'gap', 'border'],
        'announcement' => ['align', 'spacing'],
        'navbar' => ['logo_position', 'menu_position', 'sticky', 'transparent', 'logo_size', 'width', 'border'],
        'footer_links' => ['width', 'spacing', 'border'],
        'footer_bottom' => ['width', 'spacing', 'border', 'align'],
    ];

    /** Preset per elemen di blok "Bagian bebas". */
    public const array ELEMENT_OPTIONS = [
        'align' => ['auto', 'left', 'center', 'right'],
        'background' => ['auto', 'surface', 'raised', 'deep', 'black', 'white', 'ember', 'navy', 'accent', 'ink', 'transparent', 'custom'],
        'text_color' => ['auto', 'ink', 'muted', 'accent', 'flame', 'surface', 'on-accent', 'custom'],
    ];

    private const array SPACING = [
        'none' => 'py-0',
        'sm' => 'py-6 md:py-10',
        'md' => 'py-12 md:py-20',
        'lg' => 'py-16 md:py-28',
        'xl' => 'py-20 md:py-40',
    ];

    private const array BACKGROUND = [
        'surface' => 'bg-surface',
        'raised' => 'bg-surface-raised',
        'deep' => 'tone-dark bg-surface-deep',
        // Nada hitam/putih tetap: warna teks, garis, dan kartu di dalam blok ikut berubah (lihat .tone-* di app.css).
        'black' => 'tone-dark bg-surface',
        'white' => 'tone-light bg-surface',
        'ember' => 'bg-ember',
        'navy' => 'bg-navy',
        'accent' => 'bg-accent',
        'ink' => 'bg-ink',
        'transparent' => 'bg-transparent',
    ];

    /** Warna teks dipasang lewat variabel tema supaya teks utama & teks redup di dalam blok ikut berubah. */
    private const array TEXT = [
        'ink' => 'var(--color-ink)',
        'muted' => 'var(--color-ink-muted)',
        'accent' => 'var(--color-accent)',
        'flame' => 'var(--color-flame)',
        'surface' => 'var(--color-surface)',
        'on-accent' => 'var(--color-on-accent)',
    ];

    private const array ALIGN = [
        'left' => 'text-left',
        'center' => 'text-center [&_.block-actions]:justify-center [&_.block-measure]:mx-auto',
        'right' => 'text-right [&_.block-actions]:justify-end [&_.block-measure]:ml-auto',
    ];

    private const array TITLE = [
        'sm' => 'text-[clamp(1.75rem,3.5vw,2.75rem)]',
        'md' => 'text-[clamp(2.25rem,5vw,4rem)]',
        'lg' => 'text-[clamp(3rem,7vw,6rem)]',
        'xl' => 'text-[clamp(4rem,10.5vw,10.5rem)]',
    ];

    private const array BORDER = [
        'none' => '',
        'top' => 'border-t border-line',
        'bottom' => 'border-b border-line',
        'both' => 'border-y border-line',
    ];

    /**
     * @return list<string>
     */
    public static function supports(string $type): array
    {
        return [...(self::SUPPORTS[$type] ?? []), ...self::COLORS];
    }

    /**
     * Hanya kunci yang didukung jenis blok dan nilai dari daftar preset; sisanya jatuh ke bawaan.
     *
     * @param  array<array-key, mixed>  $settings
     * @return array<string, string>
     */
    public static function normalize(string $type, array $settings): array
    {
        $normalized = [];

        foreach (self::supports($type) as $key) {
            $value = $settings[$key] ?? null;
            // Data lama memakai `media_side` (left/right).
            if ($key === 'media_position' && $value === null) {
                $value = $settings['media_side'] ?? null;
            }
            $normalized[$key] = match ($key) {
                'background_custom', 'text_custom' => self::hex($value),
                default => in_array($value, self::OPTIONS[$key], true) ? $value : self::default($type, $key),
            };
        }

        return $normalized;
    }

    /**
     * @param  array<array-key, mixed>  $style
     * @return array<string, string>
     */
    public static function normalizeElementStyle(array $style): array
    {
        $normalized = [];
        foreach (self::ELEMENT_OPTIONS as $key => $options) {
            $value = $style[$key] ?? null;
            $normalized[$key] = in_array($value, $options, true) ? $value : 'auto';
        }
        $normalized['background_custom'] = self::hex($style['background_custom'] ?? null);
        $normalized['text_custom'] = self::hex($style['text_custom'] ?? null);

        return $normalized;
    }

    public static function hex(mixed $value): string
    {
        return is_string($value) && preg_match(self::HEX, $value) === 1 ? strtolower($value) : '';
    }

    public static function default(string $type, string $key): string
    {
        return match ($key) {
            'media_position' => in_array($type, ['community', 'archive'], true) ? 'left' : 'right',
            'columns_layout' => $type === 'section' ? 'equal' : 'equal',
            'valign' => 'top',
            'gap' => 'md',
            'border' => match ($type) {
                'marquee' => 'both',
                'newsletter', 'footer_bottom' => 'top',
                default => 'none',
            },
            'logo_position' => 'left',
            'menu_position' => 'right',
            'sticky' => 'yes',
            'transparent' => 'no',
            'logo_size' => 'md',
            default => 'auto',
        };
    }

    /**
     * Kelas elemen pembungkus blok: jarak atas/bawah, latar, garis. `$spacing`/`$background` = kelas bawaan blok.
     *
     * @param  array<string, string>  $settings
     */
    public static function section(array $settings, string $spacing, string $background = ''): string
    {
        return trim(implode(' ', array_filter([
            self::SPACING[$settings['spacing'] ?? 'auto'] ?? $spacing,
            self::BACKGROUND[$settings['background'] ?? 'auto'] ?? $background,
            self::BORDER[$settings['border'] ?? 'none'] ?? '',
        ])));
    }

    /**
     * @param  array<string, string>  $settings
     */
    public static function border(array $settings): string
    {
        return self::BORDER[$settings['border'] ?? 'none'] ?? '';
    }

    /**
     * Atribut style untuk warna bebas & warna teks. Hanya berisi nilai yang sudah lolos validasi hex/preset.
     *
     * @param  array<string, string>  $settings
     */
    public static function style(array $settings): string
    {
        $style = [];

        if (($settings['background'] ?? '') === 'custom' && ($settings['background_custom'] ?? '') !== '') {
            $style[] = 'background-color: '.$settings['background_custom'];
        }

        $text = match ($settings['text_color'] ?? 'auto') {
            'custom' => ($settings['text_custom'] ?? '') !== '' ? $settings['text_custom'] : null,
            'auto' => null,
            default => self::TEXT[$settings['text_color']] ?? null,
        };
        if ($text !== null) {
            $style[] = "color: {$text}";
            $style[] = "--color-ink: {$text}";
            $style[] = "--color-ink-muted: color-mix(in srgb, {$text} 72%, transparent)";
        }

        return implode('; ', $style);
    }

    /**
     * Lebar isi: di dalam container (bawaan), sempit, atau selebar layar dengan sedikit jarak tepi.
     *
     * @param  array<string, string>  $settings
     */
    public static function inner(array $settings, string $extra = ''): string
    {
        $width = match ($settings['width'] ?? 'auto') {
            'full' => 'w-full px-4 sm:px-8',
            'narrow' => 'mx-auto w-full max-w-4xl px-4 sm:px-8',
            default => 'mx-auto w-full max-w-[calc(80rem+6rem)] px-4 sm:px-8 lg:px-12',
        };

        return trim($width.' '.self::align($settings).' '.$extra);
    }

    /**
     * @param  array<string, string>  $settings
     */
    public static function align(array $settings): string
    {
        return self::ALIGN[$settings['align'] ?? 'auto'] ?? '';
    }

    /**
     * @param  array<string, string>  $settings
     */
    public static function title(array $settings, string $default): string
    {
        return self::TITLE[$settings['title_size'] ?? 'auto'] ?? $default;
    }

    /**
     * Susunan teks dan media. `grid` = kelas kolom (di layar md ke atas), `text`/`media` = kelas urutan,
     * `background` = media dipasang sebagai latar penuh di belakang teks.
     *
     * @param  array<string, string>  $settings
     * @return array{grid: string, text: string, media: string, background: bool}
     */
    public static function media(array $settings, string $columns): array
    {
        return match ($settings['media_position'] ?? 'right') {
            'left' => ['grid' => $columns, 'text' => 'md:order-last', 'media' => '', 'background' => false],
            'top' => ['grid' => '', 'text' => 'order-last', 'media' => 'mx-auto w-full max-w-3xl', 'background' => false],
            'bottom' => ['grid' => '', 'text' => '', 'media' => 'mx-auto w-full max-w-3xl', 'background' => false],
            'background' => ['grid' => '', 'text' => 'relative z-10 max-w-3xl', 'media' => '', 'background' => true],
            default => ['grid' => $columns, 'text' => '', 'media' => '', 'background' => false],
        };
    }

    /**
     * Kolom blok "Bagian bebas" (di layar md ke atas).
     *
     * @param  array<string, string>  $settings
     */
    public static function columns(array $settings, int $count): string
    {
        $grid = match (true) {
            $count <= 1 => 'md:grid-cols-1',
            $count === 2 => match ($settings['columns_layout'] ?? 'equal') {
                'wide-left' => 'md:grid-cols-[2fr_1fr]',
                'wide-right' => 'md:grid-cols-[1fr_2fr]',
                default => 'md:grid-cols-2',
            },
            $count === 3 => match ($settings['columns_layout'] ?? 'equal') {
                'wide-left', 'first-wide' => 'md:grid-cols-[2fr_1fr_1fr]',
                'wide-right' => 'md:grid-cols-[1fr_1fr_2fr]',
                default => 'md:grid-cols-3',
            },
            default => match ($settings['columns_layout'] ?? 'equal') {
                'first-wide', 'wide-left' => 'md:grid-cols-[1.6fr_repeat(3,1fr)]',
                'wide-right' => 'md:grid-cols-[repeat(3,1fr)_1.6fr]',
                default => 'md:grid-cols-2 lg:grid-cols-4',
            },
        };

        $gap = match ($settings['gap'] ?? 'md') {
            'sm' => 'gap-4 md:gap-6',
            'lg' => 'gap-10 md:gap-20',
            default => 'gap-8 md:gap-12',
        };

        $valign = match ($settings['valign'] ?? 'top') {
            'center' => 'items-center',
            'bottom' => 'items-end',
            default => 'items-start',
        };

        return "grid grid-cols-1 {$grid} {$gap} {$valign}";
    }

    /**
     * Kelas & style satu elemen di "Bagian bebas".
     *
     * @param  array<string, string>  $style
     * @return array{class: string, style: string}
     */
    public static function element(array $style): array
    {
        $background = self::BACKGROUND[$style['background'] ?? 'auto'] ?? '';
        $hasBackground = $background !== '' || ($style['background'] ?? '') === 'custom';

        return [
            'class' => trim(implode(' ', array_filter([
                self::ALIGN[$style['align'] ?? 'auto'] ?? '',
                $background,
                $hasBackground && ($style['background'] ?? '') !== 'transparent' ? 'p-5 md:p-6' : '',
            ]))),
            'style' => self::style($style),
        ];
    }
}
