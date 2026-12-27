<div>
    <x-admin.page-header :title="__('admin.collections.title')">
        <x-button :href="route('admin.collections.create')" size="sm">{{ __('admin.collections.create') }}</x-button>
    </x-admin.page-header>

    @if ($collections->isEmpty())
        <p class="admin-card text-sm text-ink-muted">{{ __('admin.collections.empty') }}</p>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($collections as $collection)
                <li wire:key="collection-{{ $collection->id }}" class="admin-card flex flex-col gap-4 p-0 sm:p-0">
                    <div class="relative aspect-[16/7] overflow-hidden bg-surface-strong">
                        @if ($url = $collection->bannerUrl())
                            <img src="{{ $url }}" alt="" class="size-full object-cover" style="object-position: {{ $collection->bannerFocusCss() }}" loading="lazy">
                        @endif
                        @if ($collection->is_featured)
                            <x-badge class="absolute top-3 left-3">{{ __('admin.collections.featured') }}</x-badge>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col gap-1 px-5">
                        <a href="{{ route('admin.collections.edit', $collection->id) }}" class="font-bold hover:text-flame">{{ $collection->name }}</a>
                        <p class="text-xs text-ink-subtle">/{{ $collection->slug }} · {{ trans_choice('admin.collections.product_count', $collection->products_count, ['count' => $collection->products_count]) }}</p>
                        @if ($collection->released_at)
                            <p class="text-xs text-ink-subtle">{{ __('admin.collections.released_at') }}: {{ $collection->released_at->translatedFormat('j M Y') }}</p>
                        @endif
                    </div>
                    <div class="flex gap-2 px-5 pb-5">
                        <x-button size="sm" variant="outline" :href="route('admin.collections.edit', $collection->id)">{{ __('admin.edit') }}</x-button>
                        <x-button size="sm" variant="ghost" class="text-flame" wire:click="delete({{ $collection->id }})" wire:confirm="{{ __('admin.collections.confirm_delete', ['name' => $collection->name]) }}">{{ __('admin.delete') }}</x-button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
