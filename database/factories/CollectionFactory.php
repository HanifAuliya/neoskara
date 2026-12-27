<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Collection>
 */
class CollectionFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'banner_path' => null,
            'banner_alt' => null,
            'banner_focus' => null,
            'is_featured' => false,
            'released_at' => now()->subWeek(),
        ];
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
