<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use App\Support\HomeContent;
use InvalidArgumentException;

final class AddPageBlock
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    /**
     * Blok baru diisi templat jenisnya. Blok langsung tampil di draf (terlihat di pratinjau);
     * pengunjung baru melihatnya setelah "Terbitkan".
     *
     * @param  string|null  $afterId  sisipkan setelah blok ini; null = paling bawah
     * @return string id blok baru
     */
    public function handle(Page $page, string $type, ?string $afterId = null): string
    {
        if (! in_array($type, $page->kind->blockTypes(), true)) {
            throw new InvalidArgumentException("Jenis blok {$type} tidak bisa dipakai di sini.");
        }

        $block = HomeContent::template($type) ?? throw new InvalidArgumentException("Jenis blok tidak dikenal: {$type}");
        $block['visible'] = true;

        $this->changeDraft->handle($page, function (array $blocks) use ($block, $afterId): array {
            $after = $afterId === null ? null : ChangeDraft::indexOf($blocks, $afterId);
            array_splice($blocks, $after === null ? count($blocks) : $after + 1, 0, [$block]);

            return $blocks;
        });

        return $block['id'];
    }
}
