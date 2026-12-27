<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Color;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Color>
 */
class ColorFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->colorName();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'hex_code' => fake()->hexColor(),
            'sort_order' => 0,
        ];
    }
}
