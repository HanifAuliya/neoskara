<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'color_id' => null,
            'path' => 'images/placeholder-product.svg',
            'alt' => fake()->sentence(4),
            'focus' => '50% 50%',
            'sort_order' => 0,
        ];
    }
}
