<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Tema global situs dari CMS. Nilainya hanya warna hex dan pilihan preset, lalu diubah menjadi
 * variabel CSS (`--color-*`, `--font-*`, `--radius-*`) yang dipakai semua komponen lewat token Tailwind.
 * Warna turunan (garis, hover, latar lebih gelap) dihitung di sini supaya admin cukup mengatur warna inti.
 *
 * @phpstan-type ThemeData array{colors: array<string, string>, font_heading: string, font_body: string, font_accent: string, radius: string, button_shape: string, button_style: string, heading_case: string}
 */
final class Theme
{
    /** Tema bawaan Neoskara (sama dengan @theme di resources/css/app.css). */
    public const array DEFAULT_COLORS = [
        'surface' => '#ffffff',
        'surface_raised' => '#f4f3f1',
        'ink' => '#0a0a0a',
        'ink_muted' => '#5c5853',
        'accent' => '#d71920',
        'on_accent' => '#ffffff',
        'flame' => '#c2410c',
        'ember' => '#3b1a0d',
        'navy' => '#1e2a47',
    ];

    /** Font yang dibundel lewat @fontsource (lihat app.css); tidak ada font eksternal. */
    public const array FONTS = [
        'archivo' => "'Archivo Variable', ui-sans-serif, system-ui, sans-serif",
        'inter' => "'Inter Variable', ui-sans-serif, system-ui, sans-serif",
        'space-grotesk' => "'Space Grotesk Variable', ui-sans-serif, system-ui, sans-serif",
        'oswald' => "'Oswald Variable', 'Arial Narrow', sans-serif",
        'playfair' => "'Playfair Display Variable', Georgia, serif",
        'cinzel' => "'Cinzel', 'Trajan Pro', Georgia, serif",
        'system' => "ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif",
    ];

    public const array OPTIONS = [
        'radius' => ['sm', 'none', 'md', 'lg'],
        'button_shape' => ['soft', 'sharp', 'rounded', 'pill'],
        'button_style' => ['solid', 'outline'],
        'heading_case' => ['upper', 'normal'],
    ];

    /** Pasangan teks/latar yang wajib lolos kontras WCAG AA (4.5:1) supaya teks tetap terbaca: [teks, latar, minimal]. */
    public const array REQUIRED_CONTRAST = [
        ['ink', 'surface', 4.5],
        ['ink', 'surface_raised', 4.5],
        ['on_accent', 'accent', 4.5],
    ];

    /**
     * Pasangan yang hanya diberi peringatan. Aksen & sorotan dipakai untuk garis, label besar, dan
     * fokus, jadi patokannya 3:1 (WCAG 1.4.11 komponen non-teks / teks besar).
     */
    public const array SUGGESTED_CONTRAST = [
        ['ink_muted', 'surface', 4.5],
        ['accent', 'surface', 3.0],
        ['flame', 'surface', 3.0],
    ];

    /**
     * @return ThemeData
     */
    public static function defaults(): array
    {
        return [
            'colors' => self::DEFAULT_COLORS,
            'font_heading' => 'archivo',
            'font_body' => 'archivo',
            'font_accent' => 'cinzel',
            'radius' => 'sm',
            'button_shape' => 'soft',
            'button_style' => 'solid',
            'heading_case' => 'upper',
        ];
    }

    /**
     * Nilai yang tidak valid jatuh ke bawaan Neoskara.
     *
     * @return ThemeData
     */
    public static function normalize(mixed $theme): array
    {
        $theme = is_array($theme) ? $theme : [];
        $defaults = self::defaults();
        $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];

        $normalized = $defaults;
        foreach (self::DEFAULT_COLORS as $key => $default) {
            $normalized['colors'][$key] = BlockLayout::hex($colors[$key] ?? null) ?: $default;
        }
        foreach (['font_heading', 'font_body', 'font_accent'] as $key) {
            $normalized[$key] = is_string($theme[$key] ?? null) && array_key_exists($theme[$key], self::FONTS) ? $theme[$key] : $defaults[$key];
        }
        foreach (self::OPTIONS as $key => $options) {
            $normalized[$key] = in_array($theme[$key] ?? null, $options, true) ? $theme[$key] : $defaults[$key];
        }

        return $normalized;
    }

    /**
     * Deklarasi variabel CSS untuk :root. Semua nilai berasal dari hex tervalidasi dan daftar preset di kelas ini.
     *
     * @param  ThemeData  $theme
     */
    public static function css(array $theme): string
    {
        $c = $theme['colors'];
        $vars = [
            '--color-surface' => $c['surface'],
            '--color-surface-raised' => $c['surface_raised'],
            '--color-surface-strong' => self::mix($c['surface_raised'], $c['ink'], 0.06),
            // surface-deep dipakai untuk latar kolom isian: lebih gelap dari latar di tema gelap, putih di tema terang.
            '--color-surface-deep' => self::luminance($c['surface']) < 0.4 ? self::mix($c['surface'], '#000000', 0.35) : '#ffffff',
            '--color-notice' => self::luminance($c['surface']) < 0.4 ? 'rgb(59 26 13 / 0.6)' : '#fdf0ea',
            '--color-ink' => $c['ink'],
            '--color-ink-muted' => $c['ink_muted'],
            '--color-ink-subtle' => self::mix($c['ink_muted'], $c['surface'], 0.3),
            '--color-line' => self::rgba($c['ink'], 0.12),
            '--color-accent' => $c['accent'],
            '--color-accent-hover' => self::mix($c['accent'], '#000000', 0.18),
            '--color-on-accent' => $c['on_accent'],
            '--color-flame' => $c['flame'],
            '--color-ember' => $c['ember'],
            '--color-navy' => $c['navy'],
            '--font-sans' => self::FONTS[$theme['font_body']],
            '--font-heading' => self::FONTS[$theme['font_heading']],
            '--font-serif' => self::FONTS[$theme['font_accent']],
            // font-stretch hanya berlaku untuk Archivo (font variabel dengan sumbu lebar).
            '--heading-stretch' => $theme['font_heading'] === 'archivo' ? '72%' : 'normal',
            '--heading-case' => $theme['heading_case'] === 'upper' ? 'uppercase' : 'none',
            '--radius-field' => ['none' => '0', 'sm' => '2px', 'md' => '8px', 'lg' => '14px'][$theme['radius']],
            '--radius-button' => ['sharp' => '0', 'soft' => '2px', 'rounded' => '10px', 'pill' => '999px'][$theme['button_shape']],
        ];

        $declarations = [];
        foreach ($vars as $name => $value) {
            $declarations[] = "{$name}: {$value};";
        }

        return ':root { '.implode(' ', $declarations).' color-scheme: '.(self::luminance($c['surface']) < 0.4 ? 'dark' : 'light').'; }';
    }

    /**
     * Pasangan warna yang kontrasnya kurang dari AA. `required` menolak simpan, `suggested` hanya peringatan.
     *
     * @param  ThemeData  $theme
     * @return array{required: list<array{0: string, 1: string, ratio: float, minimum: float}>, suggested: list<array{0: string, 1: string, ratio: float, minimum: float}>}
     */
    public static function contrastIssues(array $theme): array
    {
        $issues = ['required' => [], 'suggested' => []];
        foreach (['required' => self::REQUIRED_CONTRAST, 'suggested' => self::SUGGESTED_CONTRAST] as $level => $pairs) {
            foreach ($pairs as [$text, $background, $minimum]) {
                $ratio = self::contrast($theme['colors'][$text], $theme['colors'][$background]);
                if ($ratio < $minimum) {
                    $issues[$level][] = [$text, $background, 'ratio' => round($ratio, 2), 'minimum' => $minimum];
                }
            }
        }

        return $issues;
    }

    /** Rasio kontras WCAG 2.x antara dua warna hex. */
    public static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    public static function luminance(string $hex): float
    {
        $channels = array_map(function (int $value): float {
            $c = $value / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** Campur `$a` dengan `$b` sebanyak `$amount` (0..1). */
    private static function mix(string $a, string $b, float $amount): string
    {
        $ca = self::rgb($a);
        $cb = self::rgb($b);
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $out .= str_pad(dechex((int) round($ca[$i] + ($cb[$i] - $ca[$i]) * $amount)), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }

    private static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return "rgb({$r} {$g} {$b} / {$alpha})";
    }

    /**
     * @return array{int, int, int}
     */
    private static function rgb(string $hex): array
    {
        $hex = ltrim(BlockLayout::hex($hex) ?: '#000000', '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
