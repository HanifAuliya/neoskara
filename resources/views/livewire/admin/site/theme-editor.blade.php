@php
    use App\Support\SiteTexts;
    use App\Support\Theme;

    $tabs = ['colors', 'fonts', 'shapes', 'texts', 'store'];
    $colorLabel = fn (string $key): string => __('admin.theme.colors.'.$key);
@endphp

<div
    x-data="pageEditor({ selectable: false, urls: @js($previews) })"
    x-on:preview-refresh.window.debounce.300ms="reload()"
    class="flex flex-col gap-4 lg:h-[calc(100vh-5rem)]"
>
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <p class="text-[11px] font-bold tracking-[0.16em] text-ink-muted uppercase">{{ __('admin.nav.site') }}</p>
            <h1 class="text-2xl leading-tight md:text-3xl">{{ __('admin.nav.theme') }}</h1>
        </div>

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

            @if ($unpublished)
                <x-button size="sm" variant="ghost" wire:click="discard" wire:confirm="{{ __('admin.pages.discard_confirm') }}">{{ __('admin.pages.discard') }}</x-button>
            @endif
            <x-button size="sm" wire:click="publish" :disabled="! $unpublished" wire:loading.attr="disabled">{{ __('admin.pages.publish') }}</x-button>
        </div>
    </div>

    @if (session('status'))
        <p role="status" class="border border-line bg-surface-raised px-4 py-2.5 text-sm">{{ session('status') }}</p>
    @endif
    @error('publish')
        <p role="alert" class="border border-accent bg-ember/60 px-4 py-2.5 text-sm">{{ $message }}</p>
    @enderror

    <div class="grid min-h-0 flex-1 gap-4 lg:grid-cols-[25rem_minmax(0,1fr)]">
        <aside class="admin-card min-h-0 overflow-y-auto p-0" aria-label="{{ __('admin.pages.panel') }}">
            <div class="sticky top-0 z-10 grid grid-cols-5 border-b border-line bg-surface-raised" role="tablist">
                @foreach ($tabs as $name)
                    <button type="button" role="tab" wire:click="$set('tab', @js($name))" aria-selected="{{ $tab === $name ? 'true' : 'false' }}" class="px-2 py-3 text-[11px] font-bold tracking-[0.12em] text-ink-muted uppercase aria-selected:bg-ink aria-selected:text-surface">{{ __('admin.theme.tabs.'.$name) }}</button>
                @endforeach
            </div>

            <div class="space-y-6 p-5">
                @if ($tab === 'colors')
                    <p class="form-help mt-0">{{ __('admin.theme.colors_help') }}</p>

                    @foreach (Theme::DEFAULT_COLORS as $key => $default)
                        <div wire:key="color-{{ $key }}">
                            <label class="form-label" for="color-{{ $key }}">{{ $colorLabel($key) }}</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="color-{{ $key }}" wire:model.live.debounce.250ms="theme.colors.{{ $key }}" class="h-10 w-14 shrink-0 cursor-pointer border border-line bg-surface-deep p-1">
                                <input type="text" wire:model.live.debounce.500ms="theme.colors.{{ $key }}" aria-label="{{ $colorLabel($key) }} (hex)" class="form-input font-mono" maxlength="7" spellcheck="false" @error('theme.colors.'.$key) aria-invalid="true" @enderror>
                            </div>
                            <p class="form-help">{{ __('admin.theme.color_help.'.$key) }}</p>
                            @error('theme.colors.'.$key) <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <div class="space-y-2" aria-live="polite">
                        <h2 class="admin-heading">{{ __('admin.theme.contrast') }}</h2>
                        @forelse ([...$issues['required'], ...$issues['suggested']] as $index => $issue)
                            @php($required = $index < count($issues['required']))
                            <p @class(['border px-3 py-2 text-xs', 'border-accent bg-ember/60' => $required, 'border-flame/50' => ! $required])>
                                {{ __($required ? 'admin.theme.contrast_error' : 'admin.theme.contrast_warning', ['text' => $colorLabel($issue[0]), 'background' => $colorLabel($issue[1]), 'ratio' => number_format($issue['ratio'], 2, ',', '.'), 'minimum' => number_format($issue['minimum'], 1, ',', '.')]) }}
                            </p>
                        @empty
                            <p class="text-xs text-ink-muted">{{ __('admin.theme.contrast_ok') }}</p>
                        @endforelse
                    </div>
                @elseif ($tab === 'fonts')
                    @foreach (['font_heading', 'font_body', 'font_accent'] as $key)
                        <div wire:key="{{ $key }}">
                            <label class="form-label" for="{{ $key }}">{{ __('admin.theme.fields.'.$key) }}</label>
                            <select id="{{ $key }}" wire:model.live="theme.{{ $key }}" class="form-input">
                                @foreach (Theme::FONTS as $font => $stack)
                                    <option value="{{ $font }}">{{ __('admin.theme.fonts.'.$font) }}</option>
                                @endforeach
                            </select>
                            <p class="form-help">{{ __('admin.theme.fields.'.$key.'_help') }}</p>
                        </div>
                    @endforeach

                    <fieldset>
                        <legend class="form-label">{{ __('admin.theme.fields.heading_case') }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach (Theme::OPTIONS['heading_case'] as $option)
                                <label class="cursor-pointer border border-line px-3 py-1.5 text-xs has-checked:border-ink has-checked:bg-ink has-checked:text-surface">
                                    <input type="radio" class="sr-only" value="{{ $option }}" wire:model.live="theme.heading_case">{{ __('admin.theme.options.heading_case.'.$option) }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @elseif ($tab === 'shapes')
                    @foreach (['radius', 'button_shape', 'button_style'] as $key)
                        <fieldset wire:key="{{ $key }}">
                            <legend class="form-label">{{ __('admin.theme.fields.'.$key) }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach (Theme::OPTIONS[$key] as $option)
                                    <label class="cursor-pointer border border-line px-3 py-1.5 text-xs has-checked:border-ink has-checked:bg-ink has-checked:text-surface">
                                        <input type="radio" class="sr-only" value="{{ $option }}" wire:model.live="theme.{{ $key }}">{{ __('admin.theme.options.'.$key.'.'.$option) }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                @elseif ($tab === 'store')
                    <p class="form-help mt-0">{{ __('admin.theme.store_help') }}</p>
                    <div>
                        <label class="form-label" for="store-max-per-item">{{ __('admin.theme.store.max_per_item') }}</label>
                        <input type="number" id="store-max-per-item" min="1" max="{{ $maxPerItemLimit }}" step="1" inputmode="numeric" wire:model.live.debounce.600ms="store.max_per_item" placeholder="{{ $defaultMaxPerItem }}" class="form-input" @error('store.max_per_item') aria-invalid="true" @enderror>
                        <p class="form-help">{{ __('admin.theme.store.max_per_item_help', ['default' => $defaultMaxPerItem, 'limit' => $maxPerItemLimit]) }}</p>
                        @error('store.max_per_item') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                @else
                    <p class="form-help mt-0">{{ __('admin.theme.texts_help') }}</p>

                    @foreach (SiteTexts::KEYS as $key => $max)
                        @php($field = SiteTexts::field($key))
                        <div wire:key="text-{{ $field }}">
                            <label class="form-label" for="text-{{ $field }}">{{ __('admin.theme.texts.'.$field) }}</label>
                            @if ($max > 100)
                                <textarea id="text-{{ $field }}" rows="2" wire:model.live.debounce.600ms="texts.{{ $field }}" placeholder="{{ $defaultTexts[$key] }}" maxlength="{{ $max }}" class="form-input" @error('texts.'.$field) aria-invalid="true" @enderror></textarea>
                            @else
                                <input type="text" id="text-{{ $field }}" wire:model.live.debounce.600ms="texts.{{ $field }}" placeholder="{{ $defaultTexts[$key] }}" maxlength="{{ $max }}" class="form-input" @error('texts.'.$field) aria-invalid="true" @enderror>
                            @endif
                            @error('texts.'.$field) <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                @endif

                @if (! in_array($tab, ['texts', 'store'], true))
                    <div class="border-t border-line pt-5">
                        <x-button size="sm" variant="outline" wire:click="resetTheme" wire:confirm="{{ __('admin.theme.reset_confirm') }}">{{ __('admin.theme.reset') }}</x-button>
                        <p class="form-help">{{ __('admin.theme.reset_help') }}</p>
                    </div>
                @endif
            </div>
        </aside>

        <div class="flex min-h-[70vh] flex-col gap-2 lg:min-h-0" wire:ignore>
            <div class="flex flex-wrap items-center gap-1" role="group" aria-label="{{ __('admin.theme.preview_page') }}">
                @foreach ($previews as $name => $url)
                    <button type="button" x-on:click="page = @js($name)" x-bind:aria-pressed="(page === @js($name)).toString()" class="border border-line px-3 py-1.5 text-[11px] font-bold tracking-[0.12em] text-ink-muted uppercase aria-pressed:bg-ink aria-pressed:text-surface">{{ __('admin.theme.previews.'.$name) }}</button>
                @endforeach
            </div>
            <div class="relative min-h-0 flex-1 overflow-auto bg-surface-strong">
                <div class="mx-auto h-full transition-[width] duration-300" x-bind:style="`width: ${widths[device]}`">
                    <iframe x-ref="frame" x-bind:src="urls[page]" title="{{ __('admin.pages.preview_title') }}" class="block h-full min-h-[70vh] w-full border-0 bg-surface lg:min-h-0"></iframe>
                </div>
                <p x-show="loading" x-cloak class="absolute top-3 right-3 bg-surface/80 px-2 py-1 text-[11px] tracking-[0.12em] uppercase">{{ __('admin.pages.refreshing') }}</p>
            </div>
        </div>
    </div>
</div>
