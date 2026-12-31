<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Daftar isian setiap jenis blok halaman (termasuk header & footer) dan elemen "Bagian bebas". Dipakai untuk tiga hal:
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
 * - url              string tautan (lihat LINK_PATTERN)
 * - toggle           bool
 * - richtext         HTML terbatas, disanitasi lewat RichText
 * - menu             item menu navbar {id, label, href, visible, children[]}
 * - link_columns     kolom tautan footer {id, title, links[{id, kind, label, href, new_tab}]}
 * - columns          kolom "Bagian bebas" {id, elements[]}; bentuk elemen ada di elementFields()
 *
 * @phpstan-import-type Block from HomeContent
 *
 * @phpstan-type Field array{key: string, kind: string, required?: bool, max?: int, max_items?: int, min_items?: int, options?: list<string>, fields?: list<array{key: string, kind: string, required?: bool, max?: int, options?: list<string>}>}
 */
final class BlockSchema
{
    public const array HOMETOWN_ICONS = ['apam', 'meratus', 'murakata', 'sungai'];

    public const array SOCIAL_PLATFORMS = ['instagram', 'youtube', 'facebook', 'tiktok', 'threads', 'x', 'whatsapp'];

    /** Batas foto per blok galeri (halaman Community). */
    public const int MAX_GALLERY_PHOTOS = 30;

    public const array ELEMENT_TYPES = ['heading', 'paragraph', 'photo', 'button', 'spacer', 'products', 'links'];

    public const string ID_PATTERN = '/^[a-z0-9]{8,32}$/';

    public const int MAX_COLUMNS = 4;

    public const int MAX_ELEMENTS = 20;

    public const int MAX_MENU_ITEMS = 12;

    public const int MAX_SUBMENU_ITEMS = 10;

    public const int MAX_LINK_COLUMNS = 6;

    public const int MAX_COLUMN_LINKS = 20;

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
                // Judul boleh kosong: banner hanya foto + tombol di tengah (judul tetap ada untuk pembaca layar).
                ['key' => 'title', 'kind' => 'text', 'max' => 40],
                ['key' => 'title_outline', 'kind' => 'text', 'max' => 40],
                ['key' => 'lead', 'kind' => 'textarea', 'max' => 400],
                ['key' => 'primary', 'kind' => 'link', 'required' => true],
                ['key' => 'secondary', 'kind' => 'link'],
                ['key' => 'photos', 'kind' => 'photos', 'min_items' => 1, 'max_items' => 2],
                ['key' => 'tag', 'kind' => 'text', 'max' => 40],
            ],
            'marquee' => [
                ['key' => 'items', 'kind' => 'lines', 'min_items' => 1, 'max_items' => 12],
                // display = huruf besar (beranda), ribbon = pita tipis (header), dipisah ikon/logo kecil kalau ada.
                ['key' => 'style', 'kind' => 'select', 'options' => ['display', 'ribbon']],
                ['key' => 'icon', 'kind' => 'photo'],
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
            'story' => [
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 40],
                ['key' => 'body', 'kind' => 'textarea', 'required' => true, 'max' => 2000],
                ['key' => 'closing', 'kind' => 'textarea', 'max' => 300],
                ['key' => 'photo', 'kind' => 'photo'],
                ['key' => 'cta', 'kind' => 'link'],
            ],
            'gallery' => [
                ['key' => 'kicker', 'kind' => 'text', 'max' => 60],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 60],
                ['key' => 'text', 'kind' => 'textarea', 'max' => 600],
                ['key' => 'photos', 'kind' => 'photos', 'min_items' => 1, 'max_items' => self::MAX_GALLERY_PHOTOS],
                ['key' => 'cta', 'kind' => 'link'],
            ],
            'archive' => [
                ['key' => 'label', 'kind' => 'text', 'max' => 60],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 60],
                ['key' => 'released', 'kind' => 'text', 'max' => 40],
                ['key' => 'body', 'kind' => 'textarea', 'max' => 1500],
                ['key' => 'photos', 'kind' => 'photos', 'min_items' => 1, 'max_items' => 8],
                ['key' => 'cta', 'kind' => 'link'],
            ],
            'lookbook' => [
                ['key' => 'kicker', 'kind' => 'text', 'max' => 60],
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 60],
                ['key' => 'lead', 'kind' => 'textarea', 'max' => 600],
                ['key' => 'collection', 'kind' => 'text', 'required' => true, 'max' => 120],
                ['key' => 'cta', 'kind' => 'link'],
            ],
            'socials' => [
                ['key' => 'title', 'kind' => 'text', 'max' => 60],
                ['key' => 'items', 'kind' => 'items', 'max_items' => 8, 'fields' => [
                    ['key' => 'platform', 'kind' => 'select', 'options' => self::SOCIAL_PLATFORMS],
                    ['key' => 'href', 'kind' => 'url', 'required' => true],
                ]],
                // Nomor WhatsApp untuk tombol chat melayang di pojok kanan bawah; kosong = tombol tidak tampil.
                ['key' => 'whatsapp', 'kind' => 'text', 'max' => 20],
                ['key' => 'whatsapp_message', 'kind' => 'text', 'max' => 200],
            ],
            'newsletter' => [
                ['key' => 'title', 'kind' => 'text', 'required' => true, 'max' => 80],
                ['key' => 'text', 'kind' => 'textarea', 'max' => 300],
            ],
            'section' => [
                ['key' => 'columns', 'kind' => 'columns', 'min_items' => 1, 'max_items' => self::MAX_COLUMNS],
            ],
            'announcement' => [
                ['key' => 'text', 'kind' => 'text', 'required' => true, 'max' => 120],
                ['key' => 'highlight', 'kind' => 'text', 'max' => 60],
                ['key' => 'suffix', 'kind' => 'text', 'max' => 60],
                ['key' => 'href', 'kind' => 'url'],
            ],
            'navbar' => [
                ['key' => 'logo', 'kind' => 'photo', 'required' => true],
                ['key' => 'items', 'kind' => 'menu', 'max_items' => self::MAX_MENU_ITEMS],
                ['key' => 'show_search', 'kind' => 'toggle'],
                ['key' => 'show_account', 'kind' => 'toggle'],
                ['key' => 'show_cart', 'kind' => 'toggle'],
            ],
            'footer_links' => [
                ['key' => 'logo', 'kind' => 'photo'],
                ['key' => 'address', 'kind' => 'textarea', 'max' => 400],
                ['key' => 'columns', 'kind' => 'link_columns', 'max_items' => self::MAX_LINK_COLUMNS],
            ],
            'footer_bottom' => [
                ['key' => 'left', 'kind' => 'text', 'max' => 160],
                ['key' => 'right', 'kind' => 'text', 'max' => 160],
            ],
            default => [],
        };
    }

    /**
     * Isian elemen "Bagian bebas". Setiap elemen juga punya `id`, `type`, dan `style` (lihat BlockLayout::ELEMENT_OPTIONS).
     *
     * @return list<Field>
     */
    public static function elementFields(string $type): array
    {
        return match ($type) {
            'heading' => [
                ['key' => 'text', 'kind' => 'text', 'required' => true, 'max' => 200],
                ['key' => 'level', 'kind' => 'select', 'options' => ['h2', 'h3', 'h4']],
                ['key' => 'size', 'kind' => 'select', 'options' => ['md', 'sm', 'lg', 'xl']],
            ],
            'paragraph' => [
                ['key' => 'html', 'kind' => 'richtext', 'max' => 5000],
                ['key' => 'size', 'kind' => 'select', 'options' => ['md', 'sm', 'lg']],
            ],
            'photo' => [
                ['key' => 'photo', 'kind' => 'photo'],
                ['key' => 'ratio', 'kind' => 'select', 'options' => ['auto', 'square', 'portrait', 'landscape', 'wide']],
            ],
            'button' => [
                ['key' => 'link', 'kind' => 'link', 'required' => true],
                ['key' => 'variant', 'kind' => 'select', 'options' => ['primary', 'outline', 'light']],
                ['key' => 'new_tab', 'kind' => 'toggle'],
            ],
            'spacer' => [
                ['key' => 'size', 'kind' => 'select', 'options' => ['md', 'sm', 'lg', 'xl']],
                ['key' => 'divider', 'kind' => 'toggle'],
            ],
            'products' => [
                ['key' => 'source', 'kind' => 'select', 'options' => ['latest', 'category', 'collection']],
                ['key' => 'ref', 'kind' => 'text', 'max' => 120],
                ['key' => 'limit', 'kind' => 'select', 'options' => ['4', '2', '3', '6', '8', '12']],
            ],
            'links' => [
                ['key' => 'title', 'kind' => 'text', 'max' => 60],
                ['key' => 'items', 'kind' => 'items', 'max_items' => self::MAX_COLUMN_LINKS, 'fields' => [
                    ['key' => 'label', 'kind' => 'text', 'required' => true, 'max' => 60],
                    ['key' => 'href', 'kind' => 'url', 'required' => true],
                ]],
            ],
            default => [],
        };
    }

    /**
     * @param  array<array-key, mixed>  $element
     * @return array<string, mixed>|null
     */
    public static function normalizeElement(array $element): ?array
    {
        $type = $element['type'] ?? null;
        if (! is_string($type) || ! in_array($type, self::ELEMENT_TYPES, true)) {
            return null;
        }

        $normalized = [
            'id' => self::id($element['id'] ?? null),
            'type' => $type,
            'style' => BlockLayout::normalizeElementStyle(is_array($element['style'] ?? null) ? $element['style'] : []),
        ];
        foreach (self::elementFields($type) as $field) {
            $normalized[$field['key']] = self::normalizeValue($field, $element[$field['key']] ?? null);
        }

        return $normalized;
    }

    /**
     * Elemen baru dengan isi awal yang wajar.
     *
     * @return array<string, mixed>
     */
    public static function newElement(string $type): array
    {
        $defaults = match ($type) {
            'heading' => ['text' => __('admin.blocks.defaults.heading'), 'level' => 'h2', 'size' => 'md'],
            'paragraph' => ['html' => '<p>'.e(__('admin.blocks.defaults.paragraph')).'</p>'],
            'button' => ['link' => ['label' => __('admin.blocks.defaults.button'), 'href' => '/shop']],
            'links' => ['title' => __('admin.blocks.defaults.links'), 'items' => [['label' => __('admin.blocks.defaults.button'), 'href' => '/shop']]],
            default => [],
        };

        return self::normalizeElement(['type' => $type, ...$defaults]) ?? [];
    }

    /**
     * @return array{id: string, elements: list<array<string, mixed>>}
     */
    public static function newColumn(): array
    {
        return ['id' => self::newId(), 'elements' => []];
    }

    public static function id(mixed $value): string
    {
        return is_string($value) && preg_match(self::ID_PATTERN, $value) === 1 ? $value : self::newId();
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, string>
     */
    public static function normalizeSettings(string $type, array $settings): array
    {
        return BlockLayout::normalize($type, $settings);
    }

    /**
     * Satu blok utuh dari data CMS; null kalau jenisnya tidak dikenal.
     *
     * @param  array<array-key, mixed>  $block
     * @return Block|null
     */
    public static function normalizeBlock(array $block): ?array
    {
        $type = $block['type'] ?? null;
        if (! is_string($type) || ! in_array($type, HomeContent::BLOCK_TYPES, true)) {
            return null;
        }

        $anchor = $block['anchor'] ?? null;

        return [
            'id' => self::id($block['id'] ?? null),
            'type' => $type,
            'anchor' => is_string($anchor) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $anchor) === 1 ? $anchor : null,
            'visible' => (bool) ($block['visible'] ?? true),
            'settings' => self::normalizeSettings($type, is_array($block['settings'] ?? null) ? $block['settings'] : []),
            'content' => self::normalize($type, is_array($block['content'] ?? null) ? $block['content'] : []),
        ];
    }

    /**
     * @return list<Block>
     */
    public static function normalizeList(mixed $blocks): array
    {
        $normalized = [];
        $seen = [];

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            $block = is_array($block) ? self::normalizeBlock($block) : null;
            if ($block === null) {
                continue;
            }
            // id dan anchor harus unik di satu halaman.
            while (isset($seen['id:'.$block['id']])) {
                $block['id'] = self::newId();
            }
            if ($block['anchor'] !== null && isset($seen['anchor:'.$block['anchor']])) {
                $block['anchor'] = null;
            }
            $seen['id:'.$block['id']] = true;
            if ($block['anchor'] !== null) {
                $seen['anchor:'.$block['anchor']] = true;
            }
            $normalized[] = $block;
        }

        return $normalized;
    }

    /**
     * Ringkasan singkat isi blok/elemen untuk daftar di editor.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function summary(array $data): string
    {
        foreach (['title', 'text', 'statement', 'html', 'left'] as $key) {
            $value = $data['content'][$key] ?? $data[$key] ?? null;
            if (is_string($value) && trim(strip_tags($value)) !== '') {
                return Str::limit(trim(html_entity_decode(strip_tags($value))), 48);
            }
        }
        $label = $data['link']['label'] ?? $data['photo']['alt'] ?? null;

        return is_string($label) ? Str::limit($label, 48) : '';
    }

    public static function newId(): string
    {
        return strtolower(Str::random(12));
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
     * @param  array{key: string, kind: string, max_items?: int, fields?: list<array{key: string, kind: string, options?: list<string>}>, options?: list<string>}  $field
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
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOL),
            'richtext' => RichText::sanitize(is_string($value) ? $value : ''),
            'menu' => self::menu($value),
            'link_columns' => self::linkColumns($value),
            'columns' => self::columns($value, $field['max_items'] ?? self::MAX_COLUMNS),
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

    /**
     * @return list<array{id: string, label: string, href: string, visible: bool, children: list<array{id: string, label: string, href: string}>}>
     */
    private static function menu(mixed $value): array
    {
        $items = [];
        foreach (array_slice(is_array($value) ? array_values($value) : [], 0, self::MAX_MENU_ITEMS) as $item) {
            $item = is_array($item) ? $item : [];
            $children = [];
            foreach (array_slice(is_array($item['children'] ?? null) ? array_values($item['children']) : [], 0, self::MAX_SUBMENU_ITEMS) as $child) {
                $child = is_array($child) ? $child : [];
                $children[] = ['id' => self::id($child['id'] ?? null), 'label' => self::text($child['label'] ?? ''), 'href' => self::text($child['href'] ?? '')];
            }
            $items[] = [
                'id' => self::id($item['id'] ?? null),
                'label' => self::text($item['label'] ?? ''),
                'href' => self::text($item['href'] ?? ''),
                'visible' => filter_var($item['visible'] ?? true, FILTER_VALIDATE_BOOL),
                'children' => $children,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{id: string, title: string, links: list<array{id: string, kind: string, label: string, href: string, new_tab: bool}>}>
     */
    private static function linkColumns(mixed $value): array
    {
        $columns = [];
        foreach (array_slice(is_array($value) ? array_values($value) : [], 0, self::MAX_LINK_COLUMNS) as $column) {
            $column = is_array($column) ? $column : [];
            $links = [];
            foreach (array_slice(is_array($column['links'] ?? null) ? array_values($column['links']) : [], 0, self::MAX_COLUMN_LINKS) as $link) {
                $link = is_array($link) ? $link : [];
                $links[] = [
                    'id' => self::id($link['id'] ?? null),
                    'kind' => ($link['kind'] ?? 'link') === 'categories' ? 'categories' : 'link',
                    'label' => self::text($link['label'] ?? ''),
                    'href' => self::text($link['href'] ?? ''),
                    'new_tab' => filter_var($link['new_tab'] ?? false, FILTER_VALIDATE_BOOL),
                ];
            }
            $columns[] = ['id' => self::id($column['id'] ?? null), 'title' => self::text($column['title'] ?? ''), 'links' => $links];
        }

        return $columns;
    }

    /**
     * @return list<array{id: string, elements: list<array<string, mixed>>}>
     */
    private static function columns(mixed $value, int $max): array
    {
        $columns = [];
        foreach (array_slice(is_array($value) ? array_values($value) : [], 0, $max) as $column) {
            $column = is_array($column) ? $column : [];
            $elements = [];
            foreach (array_slice(is_array($column['elements'] ?? null) ? array_values($column['elements']) : [], 0, self::MAX_ELEMENTS) as $element) {
                $element = is_array($element) ? self::normalizeElement($element) : null;
                if ($element !== null) {
                    $elements[] = $element;
                }
            }
            $columns[] = ['id' => self::id($column['id'] ?? null), 'elements' => $elements];
        }

        return $columns === [] ? [self::newColumn()] : $columns;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
