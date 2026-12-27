<?php

declare(strict_types=1);

namespace App\Actions\Admin\Pages;

use App\Models\Page;
use App\Support\BlockSchema;
use Illuminate\Support\Facades\DB;

final class PublishPage
{
    /** Versi terbit = draf saat ini. Foto yang hanya dipakai versi terbit lama dihapus. */
    public function handle(Page $page): Page
    {
        $before = [];

        DB::transaction(function () use ($page, &$before): void {
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $before = ChangeDraft::photoPaths($locked->published ?? []);

            $locked->draft = BlockSchema::normalizeList($locked->draft);
            $locked->published = $locked->draft;
            $locked->published_at = now();
            $locked->save();

            $page->setRawAttributes($locked->getAttributes(), true);
        });

        ChangeDraft::deleteUnused($page, $before);

        return $page;
    }
}
