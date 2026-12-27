@php
    use App\Support\BlockLayout;

    $content = $block['content'];
    $s = $block['settings'];
    $inputId = 'newsletter-email-'.$block['id'];
@endphp

<section {{ $attrs->merge(['class' => BlockLayout::section($s, 'py-12 md:py-20'), 'aria-labelledby' => $headingId]) }}>
    <div class="{{ BlockLayout::inner($s, 'grid items-center gap-6 md:grid-cols-2 md:gap-12') }}">
        <div>
            <h2 id="{{ $headingId }}" class="{{ BlockLayout::title($s, 'text-[clamp(2rem,4vw,3.25rem)]') }}">{{ $content['title'] }}</h2>
            <p class="mt-2.5 text-ink-muted">{{ $content['text'] }}</p>
        </div>

        {{-- Pendaftaran newsletter belum tersimpan; dibuat bersama notifikasi email. --}}
        <form class="flex flex-wrap gap-2.5" x-data="{ submitted: false }" x-on:submit.prevent="submitted = true; $el.reset()">
            <label for="{{ $inputId }}" class="sr-only">{{ __('store.newsletter.email') }}</label>
            <input
                id="{{ $inputId }}"
                type="email"
                name="email"
                required
                autocomplete="email"
                placeholder="{{ __('store.newsletter.placeholder') }}"
                class="min-h-12 flex-[1_1_220px] rounded-[var(--radius-field)] border border-line bg-surface-raised px-4 placeholder:text-ink-subtle focus:border-ink"
            >
            <x-button type="submit">{{ __('store.newsletter.submit') }}</x-button>
            <p x-show="submitted" x-cloak role="status" class="basis-full text-sm">{{ __('store.newsletter.soon') }}</p>
        </form>
    </div>
</section>
