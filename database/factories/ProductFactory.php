<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'material' => 'Katun combed 24s',
            'care_instructions' => 'Cuci terbalik dengan air dingin.',
            'base_price' => 150000,
            'badge' => null,
            'is_active' => true,
            'published_at' => now()->subDay(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function unpublished(): static
    {
        return $this->state(['published_at' => now()->addWeek()]);
    }
}
