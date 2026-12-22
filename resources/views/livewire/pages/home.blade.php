<div>
    {{-- Beranda dirakit dari blok berurutan (App\Support\HomeContent), siap diatur dari CMS. --}}
    @foreach ($blocks as $block)
        @include('home.blocks.'.$block['type'], ['block' => $block])
    @endforeach
</div>
