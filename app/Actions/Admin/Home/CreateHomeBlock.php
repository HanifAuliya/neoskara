<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Models\HomeBlock;
use App\Support\HomeContent;
use InvalidArgumentException;

final class CreateHomeBlock
{
    /**
     * Blok baru diisi templat jenisnya dan diletakkan di urutan terakhir dalam keadaan tersembunyi,
     * supaya admin bisa mengisi isinya dulu sebelum tampil.
     */
    public function handle(string $type): HomeBlock
    {
        $template = HomeContent::template($type) ?? throw new InvalidArgumentException("Jenis blok tidak dikenal: {$type}");

        return HomeBlock::query()->create([
            'type' => $type,
            'anchor' => null,
            'settings' => $template['settings'],
            'content' => $template['content'],
            'is_visible' => false,
            'sort_order' => (int) HomeBlock::query()->max('sort_order') + 1,
        ]);
    }
}
