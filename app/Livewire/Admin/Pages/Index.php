<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Pages;

use App\Actions\Admin\Pages\CreatePage;
use App\Actions\Admin\Pages\DeletePage;
use App\Actions\Admin\Pages\UpdatePageDetails;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Daftar halaman: beranda, halaman tambahan, header, footer. Halaman tambahan bisa dibuat, diubah, dihapus. */
#[Layout('layouts.admin')]
class Index extends Component
{
    #[Locked]
    public ?int $editingId = null;

    public string $title = '';

    public string $slug = '';

    public string $metaDescription = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Page::class);
    }

    public function edit(int $id): void
    {
        $page = Page::query()->findOrFail($id);
        $this->authorize('update', $page);

        $this->resetValidation();
        $this->editingId = $page->id;
        $this->title = $page->title;
        $this->slug = $page->slug;
        $this->metaDescription = (string) $page->meta_description;
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'title', 'slug', 'metaDescription');
    }

    public function updatedTitle(): void
    {
        if ($this->editingId === null && $this->slug === '') {
            $this->slug = str($this->title)->slug()->limit(80, '')->toString();
        }
    }

    public function save(CreatePage $createPage, UpdatePageDetails $updateDetails): void
    {
        $page = $this->editingId === null ? null : Page::query()->findOrFail($this->editingId);
        $page === null ? $this->authorize('create', Page::class) : $this->authorize('update', $page);

        $slugRules = $page?->isSpecial() ? [] : [
            'slug' => ['required', 'string', 'max:80', 'regex:'.Page::SLUG_PATTERN, Rule::unique('pages', 'slug')->ignore($page?->id)],
        ];
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'metaDescription' => ['nullable', 'string', 'max:300'],
            ...$slugRules,
        ], [], [
            'title' => __('admin.pages.fields.title'),
            'slug' => __('admin.fields.slug'),
            'metaDescription' => __('admin.pages.fields.meta'),
        ]);

        $meta = $this->metaDescription === '' ? null : $this->metaDescription;

        if ($page === null) {
            $page = $createPage->handle($this->title, $this->slug, $meta);
            $this->redirectRoute('admin.pages.edit', $page, navigate: true);

            return;
        }

        $updateDetails->handle($page, $this->title, $this->slug, $meta);
        $this->create();
        session()->flash('status', __('admin.pages.details_saved'));
    }

    public function delete(int $id, DeletePage $deletePage): void
    {
        $page = Page::query()->findOrFail($id);
        $this->authorize('deletePage', $page);

        $deletePage->handle($page);
        if ($this->editingId === $id) {
            $this->create();
        }
        session()->flash('status', __('admin.pages.deleted', ['title' => $page->title]));
    }

    public function render(): View
    {
        return view('livewire.admin.pages.index', [
            'special' => [Page::home(), Page::header(), Page::footer()],
            'pages' => Page::query()->custom()->orderBy('title')->get(),
        ])->title(__('admin.pages.title'));
    }
}
