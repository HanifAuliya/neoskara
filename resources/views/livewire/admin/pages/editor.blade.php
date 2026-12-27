@php
    use App\Support\BlockSchema;
    use App\Enums\PageKind;

    $kind = $page->kind;
    $tabs = [
        ['route' => route('admin.home.edit'), 'label' => __('admin.nav.home'), 'active' => $page->isHome()],
        ['route' => route('admin.site.header'), 'label' => __('admin.pages.kinds.header'), 'active' => $kind === PageKind::Header],
        ['route' => route('admin.site.footer'), 'label' => __('admin.pages.kinds.footer'), 'active' => $kind === PageKind::Footer],
    ];
@endphp

<div
    x-data="pageEditor"
    x-on:preview-refresh.window.debounce.150ms="reload()"
    x-on:preview-highlight.window="highlight($event.detail)"
    x-on:preview-other-region.window="other = $event.detail.region"
    class="flex flex-col gap-4 lg:h-[calc(100vh-5rem)]"
>
    {{-- Bar atas: pindah editor, status, ukuran pratinjau, terbitkan. --}}
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <p class="text-[11px] font-bold tracking-[0.16em] text-ink-muted uppercase">{{ __('admin.pages.editor_kicker') }}</p>
            <h1 class="text-2xl leading-tight md:text-3xl">{{ $page->title }}</h1>
        </div>

        <nav aria-label="{{ __('admin.pages.switch') }}" class="flex flex-wrap gap-1">
            @foreach ($tabs as $tab)
                <a href="{{ $tab['route'] }}" wire:navigate @class(['px-3 py-1.5 text-xs font-bold tracking-[0.12em] uppercase', 'bg-ink text-surface' => $tab['active'], 'border border-line text-ink-muted hover:text-ink' => ! $tab['active']])>{{ $tab['label'] }}</a>
            @endforeach
            <a href="{{ route('admin.pages.index') }}" wire:navigate @class(['px-3 py-1.5 text-xs font-bold tracking-[0.12em] uppercase', 'bg-ink text-surface' => $kind === PageKind::Page && ! $page->isHome(), 'border border-line text-ink-muted hover:text-ink' => ! ($kind === PageKind::Page && ! $page->isHome())])>{{ __('admin.nav.pages') }}</a>
        </nav>

        <div class="ml-auto flex flex-wrap items-center gap-2">
            @if ($unpublished)
                <x-badge>{{ __('admin.pages.status_draft') }}</x-badge>
            @else
                <x-badge variant="outline">{{ __('admin.pages.status_published') }}</x-badge>
            @endif

            <div class="flex border border-line" role="group" aria-label="{{ __('admin.pages.device') }}">
                @foreach (['desktop', 'tablet', 'mobile'] as $device)
                    <button type="button" x-on:click="device = @js($device)" x-bind:aria-pressed="(device === @js($device)).toString()" class="px-2.5 py-1.5 text-[11px] font-bold tracking-[0.12em] text-ink-muted uppercase aria-pressed:bg-ink aria-pressed:text-surface">{{ __('admin.pages.devices.'.$device) }}</button>
                @endforeach
            </div>

            <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="px-3 py-1.5 text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-ink">{{ __('admin.pages.open_preview') }} ↗</a>
            @if ($page->isPublished() && $unpublished)
                <x-button size="sm" variant="ghost" wire:click="discard" wire:confirm="{{ __('admin.pages.discard_confirm') }}">{{ __('admin.pages.discard') }}</x-button>
            @endif
            <x-button size="sm" wire:click="publish" :disabled="! $unpublished" wire:loading.attr="disabled">{{ __('admin.pages.publish') }}</x-button>
        </div>
    </div>

    @unless ($hasNavbar)
        <p role="alert" class="border border-flame/50 bg-ember/60 px-4 py-2.5 text-sm">{{ __('admin.pages.no_navbar') }}</p>
    @endunless

    <div x-show="other" x-cloak role="status" class="flex flex-wrap items-center gap-3 border border-line bg-surface-raised px-4 py-2.5 text-sm">
        <span x-text="other === 'header' ? @js(__('admin.pages.other_header')) : (other === 'footer' ? @js(__('admin.pages.other_footer')) : @js(__('admin.pages.other_content')))"></span>
        <a x-bind:href="other === 'header' ? @js(route('admin.site.header')) : (other === 'footer' ? @js(route('admin.site.footer')) : @js(route('admin.home.edit')))" class="font-bold text-flame underline">{{ __('admin.pages.open_editor') }}</a>
        <button type="button" class="ml-auto text-ink-muted hover:text-ink" x-on:click="other = null" aria-label="{{ __('admin.close') }}">×</button>
    </div>

    <div class="grid min-h-0 flex-1 gap-4 lg:grid-cols-[25rem_minmax(0,1fr)]">
        {{-- Panel pengaturan --}}
        <aside class="admin-card min-h-0 overflow-y-auto p-0" aria-label="{{ __('admin.pages.panel') }}">
            @if ($selected === null)
                @include('livewire.admin.pages.panel-blocks')
            @else
                @include('livewire.admin.pages.panel-block')
            @endif
        </aside>

        {{-- Pratinjau langsung (draf). Tidak disentuh Livewire supaya tidak dimuat ulang saat panel berubah. --}}
        <div class="relative min-h-[70vh] overflow-auto bg-surface-strong lg:min-h-0" wire:ignore>
            <div class="mx-auto h-full transition-[width] duration-300" x-bind:style="`width: ${widths[device]}`">
                <iframe
                    x-ref="frame"
                    src="{{ $previewUrl }}"
                    title="{{ __('admin.pages.preview_title') }}"
                    class="block h-full min-h-[70vh] w-full border-0 bg-surface lg:min-h-0"
                ></iframe>
            </div>
            <p x-show="loading" x-cloak class="absolute top-3 right-3 bg-surface/80 px-2 py-1 text-[11px] tracking-[0.12em] uppercase">{{ __('admin.pages.refreshing') }}</p>
        </div>
    </div>

    <datalist id="site-links">
        @foreach ($linkOptions as $option)
            <option value="{{ $option['href'] }}">{{ $option['label'] }}</option>
        @endforeach
    </datalist>
</div>
