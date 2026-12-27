<?php

declare(strict_types=1);

namespace App\Actions\Admin\Colors;

use App\Models\Color;

final class CreateColor
{
    public function handle(string $name, string $slug, string $hexCode): Color
    {
        return Color::query()->create([
            'name' => $name,
            'slug' => $slug,
            'hex_code' => strtolower($hexCode),
            'sort_order' => (int) Color::query()->max('sort_order') + 1,
        ]);
    }
}
