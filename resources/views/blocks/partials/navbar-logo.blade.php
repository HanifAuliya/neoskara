<a href="{{ route('home') }}" class="shrink-0">
    @if (filled($content['logo']['src']))
        <img src="{{ \App\Support\PublicImage::url($content['logo']['src']) }}" alt="{{ $content['logo']['alt'] ?: __('store.brand_home') }}" class="h-auto {{ $logoWidth }}">
    @else
        <span class="text-lg font-extrabold tracking-[0.2em] uppercase">{{ config('app.name') }}</span>
    @endif
</a>
