<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Products;

use App\Actions\Admin\Products\DeleteProduct;
use App\Actions\Admin\Products\RestoreProduct;
use App\Actions\Admin\Products\SearchAdminProducts;
use App\Actions\Admin\Products\SetProductActive;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    #[Url(as: 'status', except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function toggleActive(int $id, SetProductActive $setActive): void
    {
        $product = Product::query()->findOrFail($id);
        $this->authorize('update', $product);

        $setActive->handle($product, ! $product->is_active);
    }

    public function delete(int $id, DeleteProduct $deleteProduct): void
    {
        $product = Product::query()->findOrFail($id);
        $this->authorize('delete', $product);

        $deleteProduct->handle($product);
        session()->flash('status', __('admin.products.deleted', ['name' => $product->name]));
    }

    public function restore(int $id, RestoreProduct $restoreProduct): void
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $product);

        $restoreProduct->handle($product);
        session()->flash('status', __('admin.products.restored', ['name' => $product->name]));
    }

    public function render(SearchAdminProducts $searchProducts): View
    {
        $categoryId = ctype_digit($this->category) ? (int) $this->category : null;

        return view('livewire.admin.products.index', [
            'products' => $searchProducts->handle($this->search, $categoryId, ProductStatus::tryFrom($this->status)),
            'categories' => Category::query()->with('children')->topLevel()->ordered()->get(),
            'statuses' => ProductStatus::cases(),
        ])->title(__('admin.products.title'));
    }
}
