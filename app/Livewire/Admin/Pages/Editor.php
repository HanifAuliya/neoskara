<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Pages;

use App\Actions\Admin\Pages\AddPageBlock;
use App\Actions\Admin\Pages\DeletePageBlock;
use App\Actions\Admin\Pages\DiscardPageDraft;
use App\Actions\Admin\Pages\DuplicatePageBlock;
use App\Actions\Admin\Pages\PublishPage;
use App\Actions\Admin\Pages\SetPageBlockVisibility;
use App\Actions\Admin\Pages\SortPageBlock;
use App\Actions\Admin\Pages\StorePageImage;
use App\Actions\Admin\Pages\UpdatePageBlock;
use App\Enums\PageKind;
use App\Livewire\Admin\Forms\BlockForm;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Support\BlockRules;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Editor visual ala Google Sites untuk beranda, halaman tambahan, header, dan footer.
 * Kiri: panel (daftar blok yang bisa di-drag, lalu pengaturan blok/elemen terpilih).
 * Kanan: pratinjau draf di iframe; klik blok/elemen di pratinjau untuk memilihnya.
 * Setiap perubahan langsung disimpan ke draf; pengunjung baru melihatnya setelah "Terbitkan".
 *
 * @phpstan-import-type Block from \App\Support\HomeContent
 */
#[Layout('layouts.admin')]
class Editor extends Component
{
    use WithFileUploads;

    public const int MAX_PHOTO_KB = 8 * 1024;

    public Page $page;

    public BlockForm $form;

    #[Locked]
    public ?string $selectedId = null;

    #[Locked]
    public ?string $elementId = null;

    /**
     * Unggahan foto per lokasi foto di isi blok (titik diganti "__").
     *
     * @var array<string, TemporaryUploadedFile|null>
     */
    public array $uploads = [];

    public string $newType = '';

    public function mount(?Page $page = null): void
    {
        $this->page = $page ?? match (request()->route()?->getName()) {
            'admin.site.header' => Page::header(),
            'admin.site.footer' => Page::footer(),
            default => Page::home(),
        };
        $this->authorize('update', $this->page);
    }

    public function select(string $id, ?string $elementId = null): void
    {
        $this->authorize('update', $this->page);

        $block = $this->block($id);
        if ($block === null) {
            return;
        }

        $this->resetValidation();
        $this->reset('uploads');
        $this->selectedId = $id;
        $this->form->load($block);
        $this->elementId = $elementId !== null && $this->form->findElement($elementId) !== null ? $elementId : null;
        $this->highlight(scroll: true);
    }

    /** Dipanggil dari klik di pratinjau. Blok header/footer di pratinjau halaman diarahkan ke editornya. */
    public function selectFromPreview(string $region, string $id, ?string $elementId = null): void
    {
        $own = match ($this->page->kind) {
            PageKind::Header => 'header',
            PageKind::Footer => 'footer',
            PageKind::Page => 'page',
        };

        if ($region !== $own) {
            $this->dispatch('preview-other-region', region: $region);

            return;
        }

        $this->select($id, $elementId);
    }

    public function selectElement(?string $elementId): void
    {
        $this->elementId = $elementId !== null && $this->form->findElement($elementId) !== null ? $elementId : null;
        $this->resetValidation();
        $this->highlight(scroll: true);
    }

    public function deselect(): void
    {
        $this->reset('selectedId', 'elementId', 'uploads');
        $this->resetValidation();
        $this->highlight();
    }

    /**
     * Setiap perubahan isian disimpan otomatis ke draf (kalau lolos validasi).
     */
    public function updated(string $property): void
    {
        if (str_starts_with($property, 'form.') && $this->selectedId !== null) {
            $this->saveSelected();
        }
    }

    public function addBlock(AddPageBlock $addBlock, ?string $afterId = null): void
    {
        $this->authorize('update', $this->page);
        $this->validate(['newType' => ['required', Rule::in($this->page->kind->blockTypes())]], attributes: ['newType' => __('admin.blocks.block_type')]);

        $id = $addBlock->handle($this->page, $this->newType, $afterId ?? $this->selectedId);
        $this->reset('newType');
        $this->refreshPreview();
        $this->select($id);
    }

    public function sortBlock(string $id, int $position, SortPageBlock $sortBlock): void
    {
        $this->authorize('update', $this->page);
        $sortBlock->handle($this->page, $id, $position);
        $this->refreshPreview();
    }

    public function toggleVisible(string $id, SetPageBlockVisibility $setVisibility): void
    {
        $this->authorize('update', $this->page);
        $block = $this->block($id);
        if ($block === null) {
            return;
        }

        $setVisibility->handle($this->page, $id, ! $block['visible']);
        if ($this->selectedId === $id) {
            $this->form->visible = ! $block['visible'];
        }
        $this->refreshPreview();
    }

    public function duplicateBlock(string $id, DuplicatePageBlock $duplicateBlock): void
    {
        $this->authorize('update', $this->page);
        $newId = $duplicateBlock->handle($this->page, $id);
        $this->refreshPreview();
        if ($newId !== null) {
            $this->select($newId);
        }
    }

    public function deleteBlock(string $id, DeletePageBlock $deleteBlock): void
    {
        $this->authorize('update', $this->page);
        $deleteBlock->handle($this->page, $id);
        if ($this->selectedId === $id) {
            $this->deselect();
        }
        $this->refreshPreview();
    }

    public function publish(PublishPage $publishPage): void
    {
        $this->authorize('publish', $this->page);
        $publishPage->handle($this->page);
        session()->flash('status', __('admin.pages.published'));
    }

    public function discard(DiscardPageDraft $discardDraft): void
    {
        $this->authorize('update', $this->page);
        $discardDraft->handle($this->page);
        if ($this->selectedId !== null) {
            $this->block($this->selectedId) === null ? $this->deselect() : $this->select($this->selectedId, $this->elementId);
        }
        $this->refreshPreview();
        session()->flash('status', __('admin.pages.discarded'));
    }

    /* Operasi daftar di dalam blok terpilih (kolom, elemen, item menu, tautan, foto). */

    public function addItem(string $path): void
    {
        if ($this->form->addItem($path)) {
            $this->saveSelected();
        }
    }

    public function removeItem(string $path, int $index): void
    {
        if ($this->form->removeItem($path, $index)) {
            $this->saveSelected();
        }
    }

    public function moveItem(string $path, int $index, int $direction): void
    {
        if ($this->form->moveItem($path, $index, $direction)) {
            $this->saveSelected();
        }
    }

    /** Handler wire:sort untuk daftar ber-id; lokasi daftar dikirim lewat wire:sort:group-id. */
    public function sortList(string $id, int $position, string $path): void
    {
        if ($this->form->sortItem($path, $id, $position)) {
            $this->saveSelected();
        }
    }

    public function addCategoriesLink(int $column): void
    {
        if ($this->form->addCategoriesLink($column)) {
            $this->saveSelected();
        }
    }

    public function addElement(int $column, string $type): void
    {
        $element = $this->form->addElement($column, $type);
        if ($element !== null) {
            $this->elementId = (string) $element['id'];
            $this->saveSelected();
            $this->highlight(scroll: true);
        }
    }

    public function removeElement(string $id): void
    {
        if ($this->form->removeElement($id)) {
            if ($this->elementId === $id) {
                $this->elementId = null;
            }
            $this->saveSelected();
        }
    }

    public function duplicateElement(string $id): void
    {
        $copy = $this->form->duplicateElement($id);
        if ($copy !== null) {
            $this->elementId = $copy;
            $this->saveSelected();
        }
    }

    /** Handler wire:sort elemen (grup antarkolom): parameter ketiga = id kolom tujuan. */
    public function sortElement(string $id, int $position, string $columnId): void
    {
        if ($this->form->moveElement($id, $position, $columnId)) {
            $this->saveSelected();
        }
    }

    /** Foto diunggah langsung saat dipilih, lalu ikut tersimpan ke draf. */
    public function updatedUploads(mixed $value, string $token, StorePageImage $storeImage): void
    {
        $this->authorize('update', $this->page);

        $path = str_replace('__', '.', $token);
        if ($this->selectedId === null || ! $this->form->isPhotoPath($path)) {
            unset($this->uploads[$token]);

            return;
        }

        $this->validate([
            "uploads.{$token}" => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_PHOTO_KB)->dimensions(Rule::dimensions()->maxWidth(8000)->maxHeight(8000))],
        ], [], ["uploads.{$token}" => __('admin.images.photo')]);

        $file = $this->uploads[$token];
        if ($file instanceof TemporaryUploadedFile) {
            data_set($this->form->content, $path.'.src', $storeImage->handle($file));
            if (data_get($this->form->content, $path.'.alt') === '') {
                data_set($this->form->content, $path.'.alt', __('admin.blocks.defaults.alt'));
            }
        }
        unset($this->uploads[$token]);
        $this->saveSelected();
    }

    public function render(): View
    {
        $blocks = $this->page->draftBlocks();
        $selected = $this->selectedId === null ? null : $this->block($this->selectedId);
        $kind = $this->page->kind;

        return view('livewire.admin.pages.editor', [
            'blocks' => $blocks,
            'selected' => $selected,
            'types' => $kind->blockTypes(),
            'element' => $this->selectedElement(),
            'maxPhotoKb' => self::MAX_PHOTO_KB,
            'hasNavbar' => $kind !== PageKind::Header || collect($blocks)->contains(fn (array $block): bool => $block['type'] === 'navbar' && $block['visible']),
            'unpublished' => $this->page->hasUnpublishedChanges(),
            'previewUrl' => route('admin.preview', $this->page),
            'linkOptions' => $this->linkOptions(),
        ])->title(__('admin.pages.editor_title', ['page' => $this->page->title]));
    }

    private function saveSelected(): void
    {
        if ($this->selectedId === null) {
            return;
        }
        $this->authorize('update', $this->page);

        $content = $this->form->content;
        $others = collect($this->page->draftBlocks())
            ->reject(fn (array $block): bool => $block['id'] === $this->selectedId)
            ->pluck('anchor')->filter()->values()->all();

        $this->validate(
            BlockRules::block($this->form->type, $content, $others, 'form.'),
            [],
            BlockRules::attributes($this->form->type, $content, 'form.'),
        );

        app(UpdatePageBlock::class)->handle($this->page, $this->selectedId, $this->form->data());
        $this->refreshPreview();
    }

    /**
     * @return Block|null
     */
    private function block(string $id): ?array
    {
        foreach ($this->page->draftBlocks() as $block) {
            if ($block['id'] === $id) {
                return $block;
            }
        }

        return null;
    }

    /**
     * @return array{column: int, index: int, path: string, data: array<string, mixed>}|null
     */
    private function selectedElement(): ?array
    {
        $at = $this->elementId === null ? null : $this->form->findElement($this->elementId);
        if ($at === null) {
            return null;
        }

        return [
            'column' => $at[0],
            'index' => $at[1],
            'path' => "columns.{$at[0]}.elements.{$at[1]}",
            'data' => $this->form->columns()[$at[0]]['elements'][$at[1]],
        ];
    }

    /**
     * Saran tautan untuk isian link (datalist): halaman, kategori, koleksi, dan anchor beranda.
     *
     * @return list<array{href: string, label: string}>
     */
    private function linkOptions(): array
    {
        $options = [['href' => '/', 'label' => __('admin.nav.home')], ['href' => '/shop', 'label' => __('store.catalog.shop_title')]];

        foreach (Page::query()->custom()->orderBy('title')->get(['slug', 'title']) as $page) {
            $options[] = ['href' => '/halaman/'.$page->slug, 'label' => $page->title];
        }
        foreach (Category::query()->ordered()->get(['slug', 'name']) as $category) {
            $options[] = ['href' => '/kategori/'.$category->slug, 'label' => $category->name];
        }
        foreach (Collection::query()->orderBy('name')->get(['slug', 'name']) as $collection) {
            $options[] = ['href' => '/koleksi/'.$collection->slug, 'label' => $collection->name];
        }
        foreach (Page::home()->draftBlocks() as $block) {
            if ($block['anchor'] !== null) {
                $options[] = ['href' => '/#'.$block['anchor'], 'label' => __('admin.nav.home').' › #'.$block['anchor']];
            }
        }

        return $options;
    }

    private function refreshPreview(): void
    {
        $this->dispatch('preview-refresh');
    }

    private function highlight(bool $scroll = false): void
    {
        $this->dispatch('preview-highlight', block: $this->selectedId, element: $this->elementId, scroll: $scroll);
    }
}
