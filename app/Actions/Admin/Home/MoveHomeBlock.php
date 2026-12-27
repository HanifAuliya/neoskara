<?php

declare(strict_types=1);

namespace App\Actions\Admin\Home;

use App\Models\HomeBlock;
use Illuminate\Support\Facades\DB;

final class MoveHomeBlock
{
    /**
     * Geser blok satu langkah (-1 naik, 1 turun). Urutan semua blok ditulis ulang 0..n
     * supaya tidak ada nilai sort_order kembar.
     */
    public function handle(HomeBlock $block, int $direction): void
    {
        DB::transaction(function () use ($block, $direction): void {
            $ids = HomeBlock::query()->ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($block->id, $ids, true);
            $to = $from === false ? false : $from + ($direction < 0 ? -1 : 1);

            if ($from === false || $to < 0 || $to >= count($ids)) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $order => $id) {
                HomeBlock::query()->whereKey($id)->update(['sort_order' => $order]);
            }
        });
    }
}
