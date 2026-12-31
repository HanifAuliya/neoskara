@if ($items !== [])
    <nav aria-label="{{ __('store.nav.label') }}" class="{{ $deskMenu }}">
        <ul @class(['flex items-center', 'gap-5 2xl:gap-8' => $wide, 'gap-6 lg:gap-8' => ! $wide])>
            @foreach ($items as $item)
                @if ($item['children'] === [])
                    <li><a href="{{ $item['href'] ?: '#' }}" class="{{ $linkClass }}">{{ $item['label'] }}</a></li>
                @else
                    <li class="relative" x-data="{ sub: false }" x-on:mouseenter="sub = true" x-on:mouseleave="sub = false" x-on:focusin="sub = true" x-on:focusout="if (! $el.contains($event.relatedTarget)) sub = false">
                        <a href="{{ $item['href'] ?: '#' }}" class="{{ $linkClass }}" x-bind:aria-expanded="sub.toString()" aria-haspopup="true">{{ $item['label'] }} <span aria-hidden="true" class="text-[10px]">▾</span></a>
                        <ul x-show="sub" x-cloak x-transition.opacity class="absolute top-full left-0 z-10 min-w-48 border border-line bg-surface-raised py-2 shadow-xl">
                            @foreach ($item['children'] as $child)
                                <li><a href="{{ $child['href'] }}" class="block px-4 py-2 text-xs font-semibold tracking-[0.12em] whitespace-nowrap uppercase hover:bg-ink/5">{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
@endif
