@props(['src', 'model', 'ratio' => 'aspect-[3/4.6]', 'live' => false])

{{--
    Pilih titik fokus foto dengan klik (seperti menggeser posisi foto di Google Sites).
    Nilai "X% Y%" disimpan ke properti Livewire `$model` lewat entangle; input teks jadi cadangan keyboard.
--}}
<div
    x-data="{
        focus: $wire.entangle(@js($model)){{ $live ? '.live' : '' }},
        point() { const m = /^(\d{1,3})% (\d{1,3})%$/.exec(this.focus || ''); return m ? [Math.min(100, +m[1]), Math.min(100, +m[2])] : [50, 50] },
        pick(event) {
            const r = event.currentTarget.getBoundingClientRect();
            const clamp = (v) => Math.max(0, Math.min(100, Math.round(v)));
            this.focus = clamp((event.clientX - r.left) / r.width * 100) + '% ' + clamp((event.clientY - r.top) / r.height * 100) + '%';
        },
    }"
    {{ $attributes->class('grid grid-cols-[minmax(0,1fr)_6rem] gap-3') }}
>
    <div>
        <div class="relative cursor-crosshair overflow-hidden bg-surface-strong" x-on:click="pick($event)">
            <img src="{{ $src }}" alt="" class="block h-auto max-h-72 w-full object-contain select-none" draggable="false" loading="lazy">
            <span
                class="pointer-events-none absolute size-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow-[0_0_0_2px_rgba(0,0,0,.6)]"
                x-bind:style="`left: ${point()[0]}%; top: ${point()[1]}%`"
                aria-hidden="true"
            ></span>
        </div>
        <p class="form-help">{{ __('admin.images.focus_help') }}</p>
    </div>
    <div>
        <p class="form-label">{{ __('admin.images.preview') }}</p>
        <img src="{{ $src }}" alt="" @class(['w-full object-cover', $ratio]) x-bind:style="`object-position: ${point()[0]}% ${point()[1]}%`" loading="lazy">
        <label class="mt-2 block">
            <span class="sr-only">{{ __('admin.images.focus') }}</span>
            <input type="text" x-model.lazy="focus" class="form-input px-2 py-1 text-xs" inputmode="numeric" pattern="\d{1,3}% \d{1,3}%">
        </label>
    </div>
</div>
