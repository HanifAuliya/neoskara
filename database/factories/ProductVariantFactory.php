<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'color_id' => Color::factory(),
            'size_id' => Size::factory(),
            'sku' => fake()->unique()->bothify('NSK-????-####'),
            'price' => 150000,
            'compare_at_price' => null,
            'stock' => 10,
            'weight_grams' => 250,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(['stock' => 0]);
    }
}
