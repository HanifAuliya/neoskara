@php
    use App\Support\BlockLayout;
    use App\Support\PublicImage;

    $content = $block['content'];
    $s = $block['settings'];
    $columns = array_values(array_filter($content['columns'], fn (array $column): bool => filled($column['title']) || $column['links'] !== []));
    $count = count($columns);
    $grid = match (true) {
        $count === 0 => 'md:grid-cols-1',
        $count === 1 => 'md:grid-cols-[1.6fr_1fr]',
        $count === 2 => 'md:grid-cols-[1.6fr_repeat(2,1fr)]',
        $count === 3 => 'md:grid-cols-[1.6fr_repeat(3,1fr)]',
        default => 'md:grid-cols-[1.6fr_repeat(2,1fr)] lg:grid-cols-[1.6fr_repeat(4,1fr)]',
    };
@endphp

<footer {{ $attrs->merge(['class' => BlockLayout::section($s, 'pt-12 md:pt-20', 'tone-dark bg-surface').' text-sm text-ink-muted']) }}>
    <div class="{{ BlockLayout::inner($s, 'grid grid-cols-2 gap-8 '.$grid) }}">
        <div class="col-span-2 md:col-span-1">
            @if (filled($content['logo']['src']))
                <img src="{{ PublicImage::url($content['logo']['src']) }}" alt="{{ $content['logo']['alt'] }}" class="h-auto max-h-18 w-auto max-w-42.5" loading="lazy">
            @endif
            @if (filled($content['address']))
                <p class="mt-4 max-w-[24em]">{{ $content['address'] }}</p>
            @endif
        </div>

        @foreach ($columns as $column)
            <div>
                @if (filled($column['title']))
                    <h2 class="mb-3.5 text-xs leading-normal font-bold tracking-[0.18em] text-ink uppercase [font-stretch:normal]">{{ $column['title'] }}</h2>
                @endif
                <ul class="space-y-2">
                    @foreach ($column['links'] as $link)
                        @if ($link['kind'] === 'categories')
                            @foreach ($data['categories'] as $category)
                                <li><a href="{{ route('categories.show', $category) }}" class="hover:text-ink">{{ $category->name }}</a></li>
                            @endforeach
                        @elseif (filled($link['label']))
                            <li><a href="{{ $link['href'] ?: '#' }}" class="hover:text-ink" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</footer>
