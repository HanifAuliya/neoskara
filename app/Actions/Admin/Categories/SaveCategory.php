<?php

declare(strict_types=1);

namespace App\Actions\Admin\Categories;

use App\Models\Category;

final class SaveCategory
{
    /**
     * @param  array{name: string, slug: string, parent_id: int|null, sort_order: int}  $data
     */
    public function handle(?Category $category, array $data): Category
    {
        $category ??= new Category;
        $category->fill($data)->save();

        return $category;
    }
}
