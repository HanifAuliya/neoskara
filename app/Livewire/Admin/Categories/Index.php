<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Categories;

use App\Actions\Admin\Categories\DeleteCategory;
use App\Actions\Admin\Categories\SaveCategory;
use App\Models\Category;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Daftar kategori dua tingkat (induk → sub) dengan form tambah/ubah di halaman yang sama.
 */
#[Layout('layouts.admin')]
class Index extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $slug = '';

    public string $parentId = '';

    public int|string $sortOrder = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Category::class);
    }

    public function updatedName(): void
    {
        if ($this->editingId === null) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        $this->authorize('update', $category);

        $this->resetValidation();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->parentId = (string) $category->parent_id;
        $this->sortOrder = $category->sort_order;
    }

    public function cancel(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'name', 'slug', 'parentId', 'sortOrder');
    }

    public function save(SaveCategory $saveCategory): void
    {
        $category = $this->editingId !== null ? Category::query()->findOrFail($this->editingId) : null;
        $category === null ? $this->authorize('create', Category::class) : $this->authorize('update', $category);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'parentId' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id'), $this->validParent($category)],
            'sortOrder' => ['required', 'integer', 'min:0', 'max:9999'],
        ], attributes: [
            'name' => __('admin.categories.name'),
            'slug' => __('admin.fields.slug'),
            'parentId' => __('admin.categories.parent'),
            'sortOrder' => __('admin.fields.sort_order'),
        ]);

        $saved = $saveCategory->handle($category, [
            'name' => trim($this->name),
            'slug' => $this->slug,
            'parent_id' => $this->parentId === '' ? null : (int) $this->parentId,
            'sort_order' => (int) $this->sortOrder,
        ]);

        session()->flash('status', __($category === null ? 'admin.categories.created' : 'admin.categories.updated', ['name' => $saved->name]));
        $this->cancel();
    }

    public function delete(int $id, DeleteCategory $deleteCategory): void
    {
        $category = Category::query()->findOrFail($id);
        $this->authorize('delete', $category);

        $deleteCategory->handle($category);

        if ($this->editingId === $id) {
            $this->cancel();
        }
        session()->flash('status', __('admin.categories.deleted', ['name' => $category->name]));
    }

    public function render(): View
    {
        $categories = Category::query()
            ->topLevel()
            ->ordered()
            ->withCount('products')
            ->with(['children' => fn ($query) => $query->ordered()->withCount('products')])
            ->get();

        return view('livewire.admin.categories.index', [
            'categories' => $categories,
            'parents' => $categories->reject(fn (Category $category): bool => $category->id === $this->editingId),
        ])->title(__('admin.categories.title'));
    }

    /** Hanya dua tingkat: kategori yang punya sub tidak bisa menjadi sub, dan tidak bisa menjadi induk dirinya. */
    private function validParent(?Category $category): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($category): void {
            if ($category === null || $value === null || $value === '') {
                return;
            }

            if ((int) $value === $category->id) {
                $fail(__('admin.categories.parent_self'));
            } elseif ($category->children()->exists()) {
                $fail(__('admin.categories.parent_has_children'));
            }
        };
    }
}
