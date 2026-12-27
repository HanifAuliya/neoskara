@props(['title', 'back' => null])

<div class="mb-8 flex flex-wrap items-end justify-between gap-4">
    <div>
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-block text-xs tracking-[0.14em] text-ink-muted uppercase hover:text-ink">← {{ __('admin.back') }}</a>
        @endif
        <h1 class="text-3xl sm:text-4xl">{{ $title }}</h1>
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
    @endif
</div>
