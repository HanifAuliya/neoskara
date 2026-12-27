<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Collections;

use App\Actions\Admin\Collections\SaveCollection;
use App\Models\Collection;
use App\Support\ImageFocus;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Form extends Component
{
    use WithFileUploads;

    public const int MAX_BANNER_KB = 8 * 1024;

    public const string DATETIME_FORMAT = 'Y-m-d\TH:i';

    public ?Collection $collection = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $bannerAlt = '';

    public string $bannerFocus = ImageFocus::DEFAULT;

    public bool $isFeatured = false;

    public string $releasedAt = '';

    public ?TemporaryUploadedFile $banner = null;

    public bool $removeBanner = false;

    public function mount(?Collection $collection = null): void
    {
        if ($collection?->exists) {
            $this->authorize('update', $collection);
            $this->collection = $collection;
            $this->name = $collection->name;
            $this->slug = $collection->slug;
            $this->description = (string) $collection->description;
            $this->bannerAlt = (string) $collection->banner_alt;
            $this->bannerFocus = ImageFocus::toCss($collection->banner_focus);
            $this->isFeatured = $collection->is_featured;
            $this->releasedAt = $collection->released_at?->format(self::DATETIME_FORMAT) ?? '';
        } else {
            $this->authorize('create', Collection::class);
        }
    }

    public function updatedName(): void
    {
        if ($this->collection === null) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function save(SaveCollection $saveCollection): void
    {
        $this->collection === null
            ? $this->authorize('create', Collection::class)
            : $this->authorize('update', $this->collection);

        $hasBanner = $this->banner !== null || ($this->collection?->banner_path !== null && ! $this->removeBanner);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('collections', 'slug')->ignore($this->collection?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'banner' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_BANNER_KB)->dimensions(Rule::dimensions()->maxWidth(8000)->maxHeight(8000))],
            // Teks alt wajib kalau ada banner, demi aksesibilitas.
            'bannerAlt' => [$hasBanner ? 'required' : 'nullable', 'string', 'max:255'],
            'bannerFocus' => ['required', 'regex:'.ImageFocus::PATTERN],
            'isFeatured' => ['boolean'],
            'releasedAt' => ['nullable', 'date_format:'.self::DATETIME_FORMAT],
        ], attributes: [
            'name' => __('admin.collections.name'),
            'slug' => __('admin.fields.slug'),
            'description' => __('admin.collections.description'),
            'banner' => __('admin.collections.banner'),
            'bannerAlt' => __('admin.images.alt'),
            'bannerFocus' => __('admin.images.focus'),
            'releasedAt' => __('admin.collections.released_at'),
        ]);

        $isNew = $this->collection === null;

        $saved = $saveCollection->handle($this->collection, [
            'name' => trim($this->name),
            'slug' => $this->slug,
            'description' => trim($this->description) === '' ? null : trim($this->description),
            'banner_alt' => trim($this->bannerAlt) === '' ? null : trim($this->bannerAlt),
            'banner_focus' => ImageFocus::toCss($this->bannerFocus),
            'is_featured' => $this->isFeatured,
            'released_at' => $this->releasedAt === '' ? null : Carbon::createFromFormat(self::DATETIME_FORMAT, $this->releasedAt),
        ], $this->banner, $this->removeBanner);

        session()->flash('status', __($isNew ? 'admin.collections.created' : 'admin.collections.updated', ['name' => $saved->name]));

        if ($isNew) {
            $this->redirectRoute('admin.collections.edit', ['collection' => $saved->id]);

            return;
        }

        $this->collection = $saved->fresh();
        $this->reset('banner', 'removeBanner');
    }

    public function render(): View
    {
        $previewUrl = match (true) {
            $this->banner !== null && $this->banner->isPreviewable() => $this->banner->temporaryUrl(),
            $this->removeBanner => null,
            default => $this->collection?->bannerUrl(),
        };

        return view('livewire.admin.collections.form', [
            'previewUrl' => $previewUrl,
            'maxBannerKb' => self::MAX_BANNER_KB,
        ])->title($this->collection === null ? __('admin.collections.create') : __('admin.collections.edit', ['name' => $this->collection->name]));
    }
}
