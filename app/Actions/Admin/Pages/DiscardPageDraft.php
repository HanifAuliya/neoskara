<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use Illuminate\Support\Facades\DB;

final class DiscardPageDraft
{
    /**
     * Kembalikan draf ke versi terbit terakhir. Halaman yang belum pernah terbit tidak punya versi
     * untuk dikembalikan, jadi dibiarkan.
     */
    public function handle(Page $page): Page
    {
        $before = [];

        DB::transaction(function () use ($page, &$before): void {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            if ($locked->published === null) {
                return;
            }
            $before = ChangeDraft::photoPaths($locked->draft);

            $locked->draft = $locked->published;
            $locked->save();

            $page->setRawAttributes($locked->getAttributes(), true);
        });

        ChangeDraft::deleteUnused($page, $before);

        return $page;
    }
}
