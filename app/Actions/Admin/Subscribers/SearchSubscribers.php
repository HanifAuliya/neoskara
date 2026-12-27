<?php

declare(strict_types=1);

namespace App\Actions\Admin\Subscribers;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class SearchSubscribers
{
    /**
     * @return LengthAwarePaginator<int, Subscriber>
     */
    public function handle(string $search, ?SubscriberStatus $status, int $perPage = 25): LengthAwarePaginator
    {
        return $this->query($search, $status)->latest()->orderByDesc('id')->paginate($perPage);
    }

    /**
     * Dipakai juga oleh ekspor CSV, supaya hasil ekspor sama dengan yang terlihat di daftar.
     *
     * @return Builder<Subscriber>
     */
    public function query(string $search, ?SubscriberStatus $status): Builder
    {
        $search = trim($search);

        return Subscriber::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('email', 'like', $like)->orWhere('name', 'like', $like));
            })
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status->value));
    }
}
