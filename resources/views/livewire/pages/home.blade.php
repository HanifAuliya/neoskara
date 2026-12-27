<div>
    {{-- Beranda dirakit dari blok berurutan (tabel home_blocks, diatur lewat /admin/beranda). --}}
    @php
        $seen = [];
    @endphp
    @foreach ($blocks as $block)
        @php
            // id judul unik walau satu jenis blok dipakai lebih dari sekali.
            $seen[$block['type']] = ($seen[$block['type']] ?? 0) + 1;
            $headingId = $block['type'].'-title'.($seen[$block['type']] > 1 ? '-'.$seen[$block['type']] : '');
        @endphp
        @include('home.blocks.'.$block['type'], ['block' => $block, 'headingId' => $headingId])
    @endforeach
</div>
