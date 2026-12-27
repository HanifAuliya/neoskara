@php
    use App\Support\BlockLayout;

    $s = $block['settings'];
    $columns = $block['content']['columns'];
@endphp

{{-- Bagian bebas: 1–4 kolom, setiap kolom berisi elemen (judul, paragraf, foto, tombol, jarak, produk, tautan). --}}
<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-12 md:py-20')]) }}>
    <div class="{{ BlockLayout::inner($s, BlockLayout::columns($s, count($columns))) }}">
        @foreach ($columns as $column)
            <div class="flex min-w-0 flex-col gap-5" @if ($editing) data-column-id="{{ $column['id'] }}" @endif>
                @foreach ($column['elements'] as $element)
                    @php($look = BlockLayout::element($element['style']))
                    <div
                        @class(['min-w-0', $look['class']])
                        @if ($look['style'] !== '') style="{{ $look['style'] }}" @endif
                        @if ($editing) data-element-id="{{ $element['id'] }}" @endif
                    >
                        @include('blocks.elements.'.$element['type'], ['element' => $element, 'data' => $data])
                    </div>
                @endforeach
                @if ($editing && $column['elements'] === [])
                    <p class="border border-dashed border-line p-6 text-center text-xs tracking-[0.12em] text-ink-subtle uppercase">{{ __('admin.blocks.empty_column') }}</p>
                @endif
            </div>
        @endforeach
    </div>
</section>
