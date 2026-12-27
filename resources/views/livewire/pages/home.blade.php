<div>
    {{-- Halaman dirakit dari blok berurutan (tabel pages, diatur lewat editor di CMS). --}}
    @include('blocks.list', ['blocks' => $blocks, 'data' => $data, 'editing' => $editing])
</div>
