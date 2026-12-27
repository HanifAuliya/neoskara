<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Home;

use App\Actions\Admin\Home\CreateHomeBlock;
use App\Actions\Admin\Home\DeleteHomeBlock;
use App\Actions\Admin\Home\MoveHomeBlock;
use App\Actions\Admin\Home\SaveHomeBlock;
use App\Actions\Admin\Home\SetHomeBlockVisibility;
use App\Actions\Admin\Home\StoreHomeImage;
use App\Models\HomeBlock;
use App\Support\HomeBlockSchema;
use App\Support\HomeContent;
use App\Support\ImageFocus;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Editor beranda ala Google Sites: daftar blok (urutkan, sembunyikan, tambah, hapus) dan
 * form isi blok terpilih (teks, tautan, foto, titik fokus, sisi foto). Form disusun dari HomeBlockSchema.
 *
 * @phpstan-import-type Field from HomeBlockSchema
 */
#[Layout('layouts.admin')]
class Editor extends Component
{
    use WithFileUploads;

    public const int MAX_PHOTO_KB = 8 * 1024;

    public ?int $selectedId = null;

    public string $anchor = '';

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
     * Unggahan foto per lokasi foto di `content` (titik diganti "__").
     *
     * @var array<string, TemporaryUploadedFile|null>
     */
    public array $uploads = [];

    public string $newType = '';

    public function mount(): void
    {
        $this->authorize('viewAny', HomeBlock::class);

        $first = HomeBlock::query()->ordered()->first();
        if ($first !== null) {
            $this->select($first->id);
        }
    }

    public function select(int $id): void
    {
        $block = HomeBlock::query()->findOrFail($id);
        $this->authorize('update', $block);

        $this->resetValidation();
        $this->reset('uploads');
        $this->selectedId = $block->id;
        $this->anchor = (string) $block->anchor;
        $this->settings = HomeBlockSchema::normalizeSettings($block->type, $block->settings);
        $this->content = HomeBlockSchema::normalize($block->type, $block->content);
        $this->linesText = [];

        foreach (HomeBlockSchema::fields($block->type) as $field) {
            if ($field['kind'] === 'lines') {
                /** @var list<string> $lines */
                $lines = $this->content[$field['key']];
                $this->linesText[$field['key']] = implode("\n", $lines);
            }
        }
    }

    public function addBlock(CreateHomeBlock $createBlock): void
    {
        $this->authorize('create', HomeBlock::class);
        $this->validate(['newType' => ['required', Rule::in(HomeContent::BLOCK_TYPES)]], attributes: ['newType' => __('admin.home.block_type')]);

        $block = $createBlock->handle($this->newType);
        $this->reset('newType');
        $this->select($block->id);
        session()->flash('status', __('admin.home.added'));
    }

    public function moveBlock(int $id, int $direction, MoveHomeBlock $moveBlock): void
    {
        $block = HomeBlock::query()->findOrFail($id);
        $this->authorize('update', $block);

        $moveBlock->handle($block, $direction);
    }

    public function toggleVisible(int $id, SetHomeBlockVisibility $setVisibility): void
    {
        $block = HomeBlock::query()->findOrFail($id);
        $this->authorize('update', $block);

        $setVisibility->handle($block, ! $block->is_visible);
    }

    public function deleteBlock(int $id, DeleteHomeBlock $deleteBlock): void
    {
        $block = HomeBlock::query()->findOrFail($id);
        $this->authorize('delete', $block);

        $deleteBlock->handle($block);

        if ($this->selectedId === $id) {
            $this->reset('selectedId', 'anchor', 'settings', 'content', 'linesText', 'uploads');
        }
        session()->flash('status', __('admin.home.deleted'));
    }

    public function save(SaveHomeBlock $saveBlock): void
    {
        $block = $this->selectedBlock();
        $this->authorize('update', $block);

        $this->validate($this->rules($block), [], $this->attributes($block));

        foreach ($this->linesText as $key => $text) {
            $this->content[$key] = preg_split('/\R/', $text) ?: [];
        }

        $saveBlock->handle($block, $this->anchor === '' ? null : $this->anchor, $this->settings, $this->content);
        $this->select($block->id);
        session()->flash('status', __('admin.home.saved'));
    }

    /** Foto diunggah langsung saat dipilih; baru dipakai di beranda setelah klik Simpan. */
    public function updatedUploads(mixed $value, string $token, StoreHomeImage $storeImage): void
    {
        $block = $this->selectedBlock();
        $this->authorize('update', $block);

        $path = str_replace('__', '.', $token);
        if (! $this->isPhotoPath($block, $path)) {
            unset($this->uploads[$token]);

            return;
        }

        $this->validate([
            "uploads.{$token}" => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_PHOTO_KB)->dimensions(Rule::dimensions()->maxWidth(8000)->maxHeight(8000))],
        ], [], ["uploads.{$token}" => __('admin.images.photo')]);

        $file = $this->uploads[$token];
        if ($file instanceof TemporaryUploadedFile) {
            data_set($this->content, $path.'.src', $storeImage->handle($file));
        }
        unset($this->uploads[$token]);
    }

    public function addItem(string $key): void
    {
        $field = $this->field($key);
        if ($field === null || ! in_array($field['kind'], ['photos', 'items'], true)) {
            return;
        }

        /** @var list<mixed> $items */
        $items = $this->content[$key] ?? [];
        if (count($items) >= ($field['max_items'] ?? 20)) {
            return;
        }

        $items[] = $field['kind'] === 'photos'
            ? HomeBlockSchema::emptyPhoto()
            : HomeBlockSchema::normalizeValue($field, [[]])[0];
        $this->content[$key] = $items;
    }

    public function removeItem(string $key, int $index): void
    {
        if (! is_array($this->content[$key] ?? null)) {
            return;
        }

        unset($this->content[$key][$index]);
        $this->content[$key] = array_values($this->content[$key]);
    }

    public function moveItem(string $key, int $index, int $direction): void
    {
        $items = $this->content[$key] ?? null;
        $target = $index + ($direction < 0 ? -1 : 1);
        if (! is_array($items) || ! isset($items[$index], $items[$target])) {
            return;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
        $this->content[$key] = $items;
    }

    public function render(): View
    {
        $blocks = HomeBlock::query()->ordered()->get();
        $selected = $blocks->firstWhere('id', $this->selectedId);

        return view('livewire.admin.home.editor', [
            'blocks' => $blocks,
            'selected' => $selected,
            'fields' => $selected !== null ? HomeBlockSchema::fields($selected->type) : [],
            'types' => HomeContent::BLOCK_TYPES,
            'maxPhotoKb' => self::MAX_PHOTO_KB,
        ])->title(__('admin.home.title'));
    }

    private function selectedBlock(): HomeBlock
    {
        return HomeBlock::query()->findOrFail($this->selectedId);
    }

    /**
     * @return Field|null
     */
    private function field(string $key): ?array
    {
        $block = $this->selectedBlock();

        foreach (HomeBlockSchema::fields($block->type) as $field) {
            if ($field['key'] === $key) {
                return $field;
            }
        }

        return null;
    }

    /** Lokasi unggahan harus foto yang memang ada di skema blok (mis. "photo" atau "photos.1"). */
    private function isPhotoPath(HomeBlock $block, string $path): bool
    {
        foreach (HomeBlockSchema::fields($block->type) as $field) {
            if ($field['kind'] === 'photo' && $path === $field['key']) {
                return true;
            }
            if ($field['kind'] === 'photos' && preg_match('/^'.preg_quote($field['key'], '/').'\.(\d+)$/', $path, $m) === 1) {
                return isset($this->content[$field['key']][(int) $m[1]]);
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(HomeBlock $block): array
    {
        $rules = [
            'anchor' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('home_blocks', 'anchor')->ignore($block->id)],
        ];

        if (HomeBlockSchema::hasMediaSide($block->type)) {
            $rules['settings.media_side'] = ['required', Rule::in(HomeBlockSchema::MEDIA_SIDES)];
        }

        foreach (HomeBlockSchema::fields($block->type) as $field) {
            $key = $field['key'];
            $required = ($field['required'] ?? false) ? 'required' : 'nullable';

            match ($field['kind']) {
                'text', 'textarea' => $rules["content.{$key}"] = [$required, 'string', 'max:'.($field['max'] ?? 255)],
                'lines' => $rules["linesText.{$key}"] = ['nullable', 'string', 'max:2000', $this->lineCount($field)],
                'link' => $rules += [
                    "content.{$key}.label" => [$required, 'string', 'max:60'],
                    "content.{$key}.href" => [$required, 'string', 'max:500', 'regex:'.HomeBlockSchema::LINK_PATTERN],
                ],
                'photo' => $rules += $this->photoRules("content.{$key}", $field['required'] ?? false),
                'photos' => $rules += [
                    "content.{$key}" => ['array', 'min:'.($field['min_items'] ?? 0), 'max:'.($field['max_items'] ?? 20)],
                    ...$this->photoRules("content.{$key}.*", true),
                ],
                'items' => $rules += [
                    "content.{$key}" => ['array', 'max:'.($field['max_items'] ?? 20)],
                    ...collect($field['fields'] ?? [])->mapWithKeys(fn (array $sub): array => [
                        "content.{$key}.*.{$sub['key']}" => $sub['kind'] === 'select'
                            ? ['required', Rule::in($sub['options'] ?? [])]
                            : [($sub['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:'.($sub['max'] ?? 255)],
                    ])->all(),
                ],
                default => null,
            };
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function photoRules(string $prefix, bool $required): array
    {
        return [
            // src hanya berasal dari unggahan (uploads/...) atau aset bawaan di public/images.
            "{$prefix}.src" => [$required ? 'required' : 'nullable', 'string', 'max:255', 'regex:/^(uploads|images)\/[A-Za-z0-9_\/.\-]+$/', 'not_regex:/\.\./'],
            "{$prefix}.alt" => ["required_with:{$prefix}.src", 'nullable', 'string', 'max:255'],
            "{$prefix}.caption" => ['nullable', 'string', 'max:80'],
            "{$prefix}.focus" => ['required', 'regex:'.ImageFocus::PATTERN],
        ];
    }

    /**
     * @param  Field  $field
     */
    private function lineCount(array $field): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($field): void {
            $lines = array_filter(array_map('trim', preg_split('/\R/', is_string($value) ? $value : '') ?: []), fn (string $line): bool => $line !== '');
            $min = $field['min_items'] ?? 0;
            $max = $field['max_items'] ?? 20;

            if (count($lines) < $min) {
                $fail(__('admin.home.lines_min', ['count' => $min]));
            } elseif (count($lines) > $max) {
                $fail(__('admin.home.lines_max', ['count' => $max]));
            }
        };
    }

    /**
     * @return array<string, string>
     */
    private function attributes(HomeBlock $block): array
    {
        $attributes = [
            'anchor' => __('admin.home.anchor'),
            'settings.media_side' => __('admin.home.media_side'),
        ];

        foreach (HomeBlockSchema::fields($block->type) as $field) {
            $label = __('admin.home.fields.'.$field['key']);
            $key = $field['key'];
            $attributes["content.{$key}"] = $label;
            $attributes["linesText.{$key}"] = $label;
            $attributes["content.{$key}.label"] = $label.' ('.__('admin.home.link_label').')';
            $attributes["content.{$key}.href"] = $label.' ('.__('admin.home.link_href').')';
            foreach (['', '.*'] as $wild) {
                $attributes["content.{$key}{$wild}.src"] = $label;
                $attributes["content.{$key}{$wild}.alt"] = __('admin.images.alt');
                $attributes["content.{$key}{$wild}.caption"] = __('admin.home.caption');
                $attributes["content.{$key}{$wild}.focus"] = __('admin.images.focus');
            }
            foreach ($field['fields'] ?? [] as $sub) {
                $attributes["content.{$key}.*.{$sub['key']}"] = __('admin.home.fields.'.$sub['key']);
            }
        }

        return $attributes;
    }

    /** Dipakai view untuk nama unggahan per lokasi foto. */
    public static function uploadToken(string $path): string
    {
        return Str::replace('.', '__', $path);
    }
}
