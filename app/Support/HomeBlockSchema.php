<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Daftar isian setiap jenis blok beranda. Dipakai untuk tiga hal:
 * 1. menyusun form editor di CMS,
 * 2. membuat aturan validasi,
 * 3. merapikan data dari database (`normalize`) supaya view blok selalu menerima semua kunci yang dibutuhkan.
 *
 * Jenis isian (`kind`):
 * - text, textarea   string
 * - lines            daftar string (di editor: satu baris = satu item)
 * - link             array{label, href}
 * - photo            array{src, alt, caption, focus}
 * - photos           daftar photo
 * - items            daftar objek dengan sub-isian text/textarea/select
 *
 * @phpstan-type Field array{key: string, kind: string, required?: bool, max?: int, max_items?: int, min_items?: int, options?: list<string>, fields?: list<array{key: string, kind: string, required?: bool, max?: int, options?: list<string>}>}
 */
final class HomeBlockSchema
{
    public const array MEDIA_SIDES = ['left', 'right'];

    public const array HOMETOWN_ICONS = ['apam', 'meratus', 'murakata', 'sungai'];

    /** Tautan hanya boleh relatif ke situs ini, anchor, atau http(s); `javascript:` dan `//host` ditolak. */
    public const string LINK_PATTERN = '/^(\/(?!\/)|#|https?:\/\/)\S*$/';

    /**
     * @return list<Field>
     */
    public static function fields(string $type): array
    {
        return match ($type) {
            'hero' => [
                ['key' => 'kicker', 'kind' => 'lines', 'max_items' => 4],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 40],
                ['key' => 'title_outline', 'kind' => 'text', 'max' => 40],
                ['key' => 'lead', 'kind' => 'textarea', 'max' => 400],
                ['key' => 'primary', 'kind' => 'link', 'required' => true],
                ['key' => 'secondary', 'kind' => 'link', 'required' => true],
                ['key' => 'photos', 'kind' => 'photos', 'min_items' => 1, 'max_items' => 2],
                ['key' => 'tag', 'kind' => 'text', 'max' => 40],
            ],
            'marquee' => [
                ['key' => 'items', 'kind' => 'lines', 'min_items' => 1, 'max_items' => 12],
            ],
            'products' => [
                ['key' => 'kicker', 'kind' => 'text', 'max' => 60],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 40],
                ['key' => 'note', 'kind' => 'textarea', 'max' => 300],
            ],
            'campaign' => [
                ['key' => 'kicker', 'kind' => 'lines', 'max_items' => 4],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 40],
                ['key' => 'lines', 'kind' => 'lines', 'max_items' => 8],
                ['key' => 'ask', 'kind' => 'text', 'max' => 120],
                ['key' => 'ask_highlight', 'kind' => 'text', 'max' => 120],
                ['key' => 'ask_end', 'kind' => 'text', 'max' => 120],
                ['key' => 'body', 'kind' => 'textarea', 'max' => 800],
                ['key' => 'cta', 'kind' => 'link', 'required' => true],
                ['key' => 'photo', 'kind' => 'photo', 'required' => true],
            ],
            'community' => [
                ['key' => 'kicker', 'kind' => 'text', 'max' => 60],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 40],
                ['key' => 'body_before', 'kind' => 'textarea', 'max' => 400],
                ['key' => 'handles', 'kind' => 'lines', 'max_items' => 6],
                ['key' => 'body_after', 'kind' => 'textarea', 'max' => 600],
                ['key' => 'cta', 'kind' => 'link', 'required' => true],
            ],
            'hometown' => [
                ['key' => 'kicker', 'kind' => 'text', 'max' => 60],
                ['key' => 'statement', 'kind' => 'textarea', 'required' => true, 'max' => 400],
                ['key' => 'highlights', 'kind' => 'lines', 'max_items' => 6],
                ['key' => 'cards', 'kind' => 'items', 'max_items' => 8, 'fields' => [
                    ['key' => 'icon', 'kind' => 'select', 'options' => self::HOMETOWN_ICONS],
                    ['key' => 'label', 'kind' => 'text', 'max' => 40],
                    ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 60],
                    ['key' => 'text', 'kind' => 'textarea', 'max' => 400],
                ]],
                ['key' => 'points', 'kind' => 'items', 'max_items' => 6, 'fields' => [
                    ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 60],
                    ['key' => 'text', 'kind' => 'textarea', 'max' => 200],
                ]],
            ],
            'newsletter' => [
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 80],
                ['key' => 'text', 'kind' => 'textarea', 'max' => 300],
            ],
            default => [],
        };
    }

    /** Blok yang punya foto/ilustrasi di samping teks, jadi sisinya bisa dipindah. */
    public static function hasMediaSide(string $type): bool
    {
        return in_array($type, ['hero', 'campaign', 'community'], true);
    }

    public static function defaultMediaSide(string $type): string
    {
        return $type === 'community' ? 'left' : 'right';
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, string>
     */
    public static function normalizeSettings(string $type, array $settings): array
    {
        if (! self::hasMediaSide($type)) {
            return [];
        }

        $side = $settings['media_side'] ?? null;

        return ['media_side' => in_array($side, self::MEDIA_SIDES, true) ? $side : self::defaultMediaSide($type)];
    }

    /**
     * Isi blok dengan bentuk yang dijamin: semua kunci ada, tipe benar, kunci asing dibuang.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function normalize(string $type, array $content): array
    {
        $normalized = [];

        foreach (self::fields($type) as $field) {
            $normalized[$field['key']] = self::normalizeValue($field, $content[$field['key']] ?? null);
        }

        return $normalized;
    }

    /**
     * @return array{src: string, alt: string, caption: string, focus: string}
     */
    public static function emptyPhoto(): array
    {
        return ['src' => '', 'alt' => '', 'caption' => '', 'focus' => ImageFocus::DEFAULT];
    }

    /**
     * @param  array{key: string, kind: string, fields?: list<array{key: string, kind: string, options?: list<string>}>, options?: list<string>}  $field
     */
    public static function normalizeValue(array $field, mixed $value): mixed
    {
        return match ($field['kind']) {
            'lines' => array_values(array_filter(
                array_map(fn (mixed $line): string => self::text($line), is_array($value) ? $value : []),
                fn (string $line): bool => $line !== '',
            )),
            'link' => [
                'label' => self::text(is_array($value) ? ($value['label'] ?? '') : ''),
                'href' => self::text(is_array($value) ? ($value['href'] ?? '') : ''),
            ],
            'photo' => self::photo($value),
            'photos' => array_values(array_map(fn (mixed $photo): array => self::photo($photo), is_array($value) ? $value : [])),
            'items' => array_values(array_map(function (mixed $item) use ($field): array {
                $row = [];
                foreach ($field['fields'] ?? [] as $sub) {
                    $row[$sub['key']] = self::normalizeValue($sub, is_array($item) ? ($item[$sub['key']] ?? null) : null);
                }

                return $row;
            }, is_array($value) ? $value : [])),
            'select' => in_array($value, $field['options'] ?? [], true) ? $value : ($field['options'][0] ?? ''),
            default => self::text($value),
        };
    }

    /**
     * @return array{src: string, alt: string, caption: string, focus: string}
     */
    private static function photo(mixed $value): array
    {
        $value = is_array($value) ? $value : [];

        return [
            'src' => self::text($value['src'] ?? ''),
            'alt' => self::text($value['alt'] ?? ''),
            'caption' => self::text($value['caption'] ?? ''),
            'focus' => ImageFocus::toCss(is_string($value['focus'] ?? null) ? $value['focus'] : null),
        ];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
