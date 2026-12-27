<?php

declare(strict_types=1);

namespace App\Actions\Admin\Categories;

use App\Models\Category;
use Illuminate\Validation\ValidationException;

final class DeleteCategory
{
    /**
     * Kategori yang masih punya produk (termasuk yang terhapus) atau sub-kategori tidak boleh dihapus,
     * supaya tidak ada produk tanpa kategori dan pesanan lama tetap utuh.
     *
     * @throws ValidationException
     */
    public function handle(Category $category): void
    {
        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['delete' => __('admin.categories.has_products')]);
        }

        if ($category->children()->exists()) {
            throw ValidationException::withMessages(['delete' => __('admin.categories.has_children')]);
        }

        $category->delete();
    }
}
