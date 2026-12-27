<div>
    @if (filled($element['title']))
        <p class="mb-3.5 text-xs leading-normal font-bold tracking-[0.18em] text-ink uppercase">{{ $element['title'] }}</p>
    @endif
    <ul class="space-y-2 text-sm text-ink-muted">
        @foreach ($element['items'] as $item)
            <li><a href="{{ $item['href'] }}" class="hover:text-ink" @if (str_starts_with($item['href'], 'http')) target="_blank" rel="noopener" @endif>{{ $item['label'] }}</a></li>
        @endforeach
    </ul>
</div>
