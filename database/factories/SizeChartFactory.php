<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Size;
use App\Models\SizeChart;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SizeChart>
 */
class SizeChartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'size_id' => Size::factory(),
            'chest_cm' => 104,
            'waist_cm' => null,
            'length_cm' => 70,
            'sleeve_cm' => 22,
        ];
    }
}
