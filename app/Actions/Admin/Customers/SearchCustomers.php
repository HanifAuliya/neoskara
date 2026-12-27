<?php

declare(strict_types=1);

namespace App\Actions\Admin\Customers;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class SearchCustomers
{
    /**
     * @param  'verified'|'unverified'|null  $verified
     * @param  'yes'|'no'|null  $consent
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(string $search, ?string $verified, ?string $consent, int $perPage = 25): LengthAwarePaginator
    {
        $search = trim($search);

        return User::query()
            ->customers()
            ->with('subscriber')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($verified === 'verified', fn ($query) => $query->whereNotNull('email_verified_at'))
            ->when($verified === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->when($consent === 'yes', fn ($query) => $query->whereHas('subscriber', fn ($q) => $q->subscribed()))
            ->when($consent === 'no', fn ($query) => $query->whereDoesntHave('subscriber', fn ($q) => $q->subscribed()))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
