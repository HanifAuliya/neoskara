<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use InvalidArgumentException;

/**
 * Simpan isi satu blok ke draf. Data sudah divalidasi di editor; di sini dirapikan lagi (BlockSchema)
 * dan HTML paragraf disanitasi, jadi data dari browser tidak pernah masuk mentah.
 */
final class UpdatePageBlock
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    /**
     * @param  array{anchor: string|null, visible: bool, settings: array<string, mixed>, content: array<string, mixed>}  $data
     */
    public function handle(Page $page, string $blockId, array $data): Page
    {
        return $this->changeDraft->handle($page, function (array $blocks) use ($blockId, $data): array {
            $index = ChangeDraft::indexOf($blocks, $blockId) ?? throw new InvalidArgumentException('Blok tidak ditemukan.');

            $blocks[$index] = [
                ...$blocks[$index],
                'anchor' => $data['anchor'],
                'visible' => $data['visible'],
                'settings' => $data['settings'],
                'content' => $data['content'],
            ];

            return $blocks;
        });
    }
}
