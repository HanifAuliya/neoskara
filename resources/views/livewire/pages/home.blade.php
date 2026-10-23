<div>
    <section aria-labelledby="hero-title" class="relative">
        <div class="relative h-[70vh] min-h-[28rem] w-full overflow-hidden bg-surface-strong">
            <img
                src="{{ asset('images/placeholder-hero.svg') }}"
                alt="{{ __('store.home.hero_image_alt') }}"
                class="h-full w-full object-cover"
                fetchpriority="high"
            >
            <div class="absolute inset-0 bg-gradient-to-t from-ink/70 via-ink/20 to-transparent"></div>
            <x-container class="absolute inset-x-0 bottom-0 pb-12 sm:pb-16">
                <p class="text-xs font-semibold uppercase tracking-widest text-surface/80">{{ __('store.home.hero_eyebrow') }}</p>
                <h1 id="hero-title" class="mt-3 max-w-xl text-3xl font-bold leading-tight text-surface sm:text-5xl">
                    {{ __('store.home.hero_title') }}
                </h1>
                <p class="mt-4 max-w-md text-sm text-surface/90 sm:text-base">{{ __('store.home.hero_text') }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button href="#latest-drop" variant="secondary" class="border-surface">{{ __('store.home.hero_cta') }}</x-button>
                    <x-button href="#" variant="ghost" class="text-surface hover:bg-surface/10">{{ __('store.home.hero_secondary') }}</x-button>
                </div>
            </x-container>
        </div>
    </section>

    <section id="latest-drop" aria-labelledby="latest-drop-title" class="scroll-mt-20 py-16 sm:py-20">
        <x-container>
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="latest-drop-title" class="text-2xl font-bold sm:text-3xl">{{ __('store.home.latest_drop') }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('store.home.latest_drop_text') }}</p>
                </div>
                <a href="#" class="shrink-0 text-sm font-medium underline underline-offset-4 hover:text-ink-muted">{{ __('store.home.view_all') }}</a>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </x-container>
    </section>

    <section aria-labelledby="cta-title">
        <x-container>
            <div class="flex flex-col items-start gap-6 bg-surface-muted px-6 py-12 sm:px-12 md:flex-row md:items-center md:justify-between">
                <div class="max-w-xl">
                    <h2 id="cta-title" class="text-2xl font-bold">{{ __('store.home.cta_title') }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ __('store.home.cta_text') }}</p>
                </div>
                <x-button href="#" variant="accent" size="lg">{{ __('store.home.cta_button') }}</x-button>
            </div>
        </x-container>
    </section>
</div>
