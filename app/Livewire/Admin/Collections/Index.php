<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Collections;

use App\Actions\Admin\Collections\DeleteCollection;
use App\Models\Collection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Collection::class);
    }

    public function delete(int $id, DeleteCollection $deleteCollection): void
    {
        $collection = Collection::query()->findOrFail($id);
        $this->authorize('delete', $collection);

        $deleteCollection->handle($collection);
        session()->flash('status', __('admin.collections.deleted', ['name' => $collection->name]));
    }

    public function render(): View
    {
        return view('livewire.admin.collections.index', [
            'collections' => Collection::query()
                ->withCount('products')
                ->orderByDesc('is_featured')
                ->latest('released_at')
                ->orderBy('name')
                ->get(),
        ])->title(__('admin.collections.title'));
    }
}
