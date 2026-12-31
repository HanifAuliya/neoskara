<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Forms;

use App\Support\BlockSchema;
use Livewire\Form;

/**
 * State form untuk satu blok yang sedang diedit, plus operasi daftar (kolom, elemen, item menu, tautan).
 * Tidak menyimpan apa pun; komponen editor memvalidasi lalu memanggil Action UpdatePageBlock.
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
class BlockForm extends Form
{
    public string $type = '';

    public string $anchor = '';

    public bool $visible = true;

    /** @var array<string, mixed> */
    public array $settings = [];

    /** @var array<string, mixed> */
    public array $content = [];

    /**
     * Isian "lines" diedit sebagai teks, satu baris satu item.
     *
     * @var array<string, string>
     */
    public array $linesText = [];

    /**
     * @param  Block  $block
     */
    public function load(array $block): void
    {
        $this->type = $block['type'];
        $this->anchor = (string) $block['anchor'];
        $this->visible = $block['visible'];
        $this->settings = $block['settings'];
        $this->content = $block['content'];
        $this->linesText = [];

        foreach (BlockSchema::fields($block['type']) as $field) {
            if ($field['kind'] === 'lines') {
                /** @var list<string> $lines */
                $lines = $this->content[$field['key']];
                $this->linesText[$field['key']] = implode("\n", $lines);
            }
        }
    }

    /**
     * @return array{anchor: string|null, visible: bool, settings: array<string, mixed>, content: array<string, mixed>}
     */
    public function data(): array
    {
        $content = $this->content;
        foreach ($this->linesText as $key => $text) {
            $content[$key] = preg_split('/\R/', $text) ?: [];
        }

        return [
            'anchor' => $this->anchor === '' ? null : $this->anchor,
            'visible' => $this->visible,
            'settings' => $this->settings,
            'content' => $content,
        ];
    }

    /**
     * Tambah item ke daftar di `$path` (relatif ke content), misalnya "photos", "items", "columns.1.links".
     */
    public function addItem(string $path): bool
    {
        $list = $this->list($path);
        $item = $this->newItem($path);
        if ($list === null || $item === null || count($list) >= $this->maxItems($path)) {
            return false;
        }

        $list[] = $item;
        data_set($this->content, $path, $list);

        return true;
    }

    public function removeItem(string $path, int $index): bool
    {
        $list = $this->list($path);
        if ($list === null || ! array_key_exists($index, $list)) {
            return false;
        }

        array_splice($list, $index, 1);
        if ($path === 'columns' && $this->type === 'section' && $list === []) {
            return false;
        }
        data_set($this->content, $path, $list);

        return true;
    }

    public function moveItem(string $path, int $index, int $direction): bool
    {
        $list = $this->list($path);
        $target = $index + ($direction < 0 ? -1 : 1);
        if ($list === null || ! isset($list[$index], $list[$target])) {
            return false;
        }

        [$list[$index], $list[$target]] = [$list[$target], $list[$index]];
        data_set($this->content, $path, $list);

        return true;
    }

    /** Hasil drag: item ber-id dipindah ke posisi baru di daftar yang sama. */
    public function sortItem(string $path, string $id, int $position): bool
    {
        $list = $this->list($path);
        $index = $list === null ? false : array_search($id, array_column($list, 'id'), true);
        if ($list === null || $index === false) {
            return false;
        }

        $item = array_splice($list, (int) $index, 1);
        array_splice($list, max(0, min($position, count($list))), 0, $item);
        data_set($this->content, $path, $list);

        return true;
    }

    /** Item "daftar kategori otomatis" di kolom tautan footer. */
    public function addCategoriesLink(int $column): bool
    {
        $links = $this->list("columns.{$column}.links");
        if ($this->type !== 'footer_links' || $links === null || count($links) >= BlockSchema::MAX_COLUMN_LINKS) {
            return false;
        }

        $links[] = ['id' => BlockSchema::newId(), 'kind' => 'categories', 'label' => '', 'href' => '', 'new_tab' => false];
        data_set($this->content, "columns.{$column}.links", $links);

        return true;
    }

    /**
     * @return array<string, mixed>|null elemen baru
     */
    public function addElement(int $column, string $type): ?array
    {
        $elements = $this->list("columns.{$column}.elements");
        if ($this->type !== 'section' || $elements === null || ! in_array($type, BlockSchema::ELEMENT_TYPES, true) || count($elements) >= BlockSchema::MAX_ELEMENTS) {
            return null;
        }

        $element = BlockSchema::newElement($type);
        $elements[] = $element;
        data_set($this->content, "columns.{$column}.elements", $elements);

        return $element;
    }

    /**
     * Lokasi elemen: [indeks kolom, indeks elemen].
     *
     * @return array{int, int}|null
     */
    public function findElement(string $id): ?array
    {
        foreach ($this->columns() as $ci => $column) {
            foreach ($column['elements'] as $ei => $element) {
                if (($element['id'] ?? null) === $id) {
                    return [$ci, $ei];
                }
            }
        }

        return null;
    }

    public function removeElement(string $id): bool
    {
        $at = $this->findElement($id);
        if ($at === null) {
            return false;
        }

        return $this->removeItem("columns.{$at[0]}.elements", $at[1]);
    }

    public function duplicateElement(string $id): ?string
    {
        $at = $this->findElement($id);
        if ($at === null) {
            return null;
        }
        $elements = $this->columns()[$at[0]]['elements'];
        if (count($elements) >= BlockSchema::MAX_ELEMENTS) {
            return null;
        }

        $copy = [...$elements[$at[1]], 'id' => BlockSchema::newId()];
        array_splice($elements, $at[1] + 1, 0, [$copy]);
        data_set($this->content, "columns.{$at[0]}.elements", $elements);

        return $copy['id'];
    }

    /** Hasil drag elemen, boleh pindah antarkolom (`$columnId` = kolom tujuan). */
    public function moveElement(string $id, int $position, string $columnId): bool
    {
        $from = $this->findElement($id);
        $columns = $this->columns();
        $to = array_search($columnId, array_column($columns, 'id'), true);
        if ($from === null || $to === false || ($from[0] !== $to && count($columns[$to]['elements']) >= BlockSchema::MAX_ELEMENTS)) {
            return false;
        }

        $element = array_splice($columns[$from[0]]['elements'], $from[1], 1);
        array_splice($columns[$to]['elements'], max(0, min($position, count($columns[$to]['elements']))), 0, $element);
        $this->content['columns'] = $columns;

        return true;
    }

    /**
     * @return list<array{id: string, elements: list<array<string, mixed>>}>
     */
    public function columns(): array
    {
        /** @var list<array{id: string, elements: list<array<string, mixed>>}> $columns */
        $columns = $this->type === 'section' && is_array($this->content['columns'] ?? null) ? array_values($this->content['columns']) : [];

        return $columns;
    }

    /**
     * Lokasi foto yang boleh diisi unggahan: harus objek foto yang memang ada di isi blok.
     */
    public function isPhotoPath(string $path): bool
    {
        if (preg_match('/^[a-z_]+(?:\.\d+(?:\.[a-z_]+(?:\.\d+(?:\.[a-z_]+)?)?)?)?$/', $path) !== 1) {
            return false;
        }
        $value = data_get($this->content, $path);

        return is_array($value) && array_key_exists('src', $value) && array_key_exists('focus', $value);
    }

    /**
     * @return list<mixed>|null
     */
    private function list(string $path): ?array
    {
        if (preg_match('/^[a-z_]+(?:\.\d+\.[a-z_]+)*$/', $path) !== 1) {
            return null;
        }
        $value = data_get($this->content, $path);

        return is_array($value) && array_is_list($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function newItem(string $path): ?array
    {
        $last = (string) last(explode('.', $path));

        return match (true) {
            $last === 'photos' => BlockSchema::emptyPhoto(),
            $this->type === 'section' && $path === 'columns' => BlockSchema::newColumn(),
            $this->type === 'footer_links' && $path === 'columns' => ['id' => BlockSchema::newId(), 'title' => __('admin.blocks.defaults.column'), 'links' => []],
            $this->type === 'footer_links' && $last === 'links' => ['id' => BlockSchema::newId(), 'kind' => 'link', 'label' => __('admin.blocks.defaults.link'), 'href' => '/', 'new_tab' => false],
            $this->type === 'navbar' && $path === 'items' => ['id' => BlockSchema::newId(), 'label' => __('admin.blocks.defaults.menu'), 'href' => '/', 'visible' => true, 'children' => []],
            $this->type === 'navbar' && $last === 'children' => ['id' => BlockSchema::newId(), 'label' => __('admin.blocks.defaults.menu'), 'href' => '/'],
            $this->type === 'section' && $last === 'items' => ['label' => __('admin.blocks.defaults.link'), 'href' => '/'],
            $this->type === 'hometown' && $path === 'cards' => ['icon' => BlockSchema::HOMETOWN_ICONS[0], 'label' => '', 'title' => '', 'text' => ''],
            $this->type === 'hometown' && $path === 'points' => ['title' => '', 'text' => ''],
            $this->type === 'socials' && $path === 'items' => ['platform' => BlockSchema::SOCIAL_PLATFORMS[0], 'href' => 'https://'],
            default => null,
        };
    }

    private function maxItems(string $path): int
    {
        $last = (string) last(explode('.', $path));

        return match (true) {
            $last === 'photos' => match ($this->type) {
                'gallery' => BlockSchema::MAX_GALLERY_PHOTOS,
                'archive' => 8,
                default => 2,
            },
            $this->type === 'section' && $path === 'columns' => BlockSchema::MAX_COLUMNS,
            $this->type === 'footer_links' && $path === 'columns' => BlockSchema::MAX_LINK_COLUMNS,
            $last === 'links', $last === 'items' && $this->type === 'section' => BlockSchema::MAX_COLUMN_LINKS,
            $this->type === 'navbar' && $path === 'items' => BlockSchema::MAX_MENU_ITEMS,
            $last === 'children' => BlockSchema::MAX_SUBMENU_ITEMS,
            default => 8,
        };
    }

    /** Dipakai view untuk nama unggahan per lokasi foto. */
    public static function uploadToken(string $path): string
    {
        return str_replace('.', '__', $path);
    }
}
