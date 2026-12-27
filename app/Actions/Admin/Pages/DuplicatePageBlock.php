<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use App\Support\BlockSchema;

final class DuplicatePageBlock
{
    public function __construct(private readonly ChangeDraft $changeDraft) {}

    /**
     * Salinan diletakkan tepat di bawah aslinya. Semua id (blok, kolom, elemen, item menu) dibuat baru
     * dan anchor dikosongkan karena harus unik.
     *
     * @return string|null id salinan
     */
    public function handle(Page $page, string $blockId): ?string
    {
        $newId = null;

        $this->changeDraft->handle($page, function (array $blocks) use ($blockId, &$newId): array {
            $index = ChangeDraft::indexOf($blocks, $blockId);
            if ($index === null) {
                return $blocks;
            }

            $copy = self::freshIds($blocks[$index]);
            $copy['anchor'] = null;
            $newId = $copy['id'];
            array_splice($blocks, $index + 1, 0, [$copy]);

            return $blocks;
        });

        return $newId;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private static function freshIds(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($key === 'id' && is_string($value)) {
                $data[$key] = BlockSchema::newId();
            } elseif (is_array($value)) {
                $data[$key] = self::freshIds($value);
            }
        }

        return $data;
    }
}
