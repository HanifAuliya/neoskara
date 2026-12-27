{{--
    Daftar blok halaman/header/footer. Dipakai beranda, halaman tambahan, layout (header & footer),
    dan pratinjau CMS. $editing = pratinjau: setiap blok diberi data-block-id untuk klik-pilih.
--}}
@php
    $seen = [];
@endphp
@foreach ($blocks as $block)
    @php
        // id judul unik walau satu jenis blok dipakai lebih dari sekali.
        $seen[$block['type']] = ($seen[$block['type']] ?? 0) + 1;
        $headingId = ($prefix ?? '').$block['type'].'-title'.($seen[$block['type']] > 1 ? '-'.$seen[$block['type']] : '');
        $attrs = new \Illuminate\View\ComponentAttributeBag(array_filter([
            'id' => $block['anchor'],
            'data-block-id' => $editing ? $block['id'] : null,
            'data-block-hidden' => $editing && ! $block['visible'] ? 'true' : null,
            'data-block-region' => $editing ? ($region ?? 'page') : null,
            'style' => \App\Support\BlockLayout::style($block['settings']) ?: null,
        ], fn ($value) => $value !== null));
    @endphp
    @include('blocks.'.$block['type'], ['block' => $block, 'headingId' => $headingId, 'attrs' => $attrs, 'data' => $data, 'editing' => $editing])
@endforeach
