@php
    use App\Enums\CampaignStatus;
    $status = $campaign?->status ?? CampaignStatus::Draft;
@endphp

<div @if ($status === CampaignStatus::Sending) wire:poll.5s @endif>
    <x-admin.page-header :title="$campaign ? $campaign->name : __('admin.campaigns.create')" :back="route('admin.campaigns.index')">
        <x-badge :variant="$status->badgeVariant()">{{ $status->label() }}</x-badge>
        @if ($campaign && $editable)
            <x-button size="sm" variant="ghost" class="text-flame" wire:click="delete" wire:confirm="{{ __('admin.confirm_delete', ['name' => $campaign->name]) }}">{{ __('admin.delete') }}</x-button>
        @endif
    </x-admin.page-header>

    @unless ($editable)
        <div class="mb-6 border border-line bg-surface-raised px-4 py-3 text-sm text-ink-muted">{{ __('admin.campaigns.readonly') }}</div>
    @endunless

    <div class="grid gap-6 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div class="min-w-0 space-y-6">
            @if ($campaign && $status !== CampaignStatus::Draft)
                <section class="admin-card space-y-4" aria-labelledby="campaign-stats">
                    <h2 id="campaign-stats" class="admin-heading">{{ __('admin.campaigns.sections.stats') }}</h2>
                    @if ($status === CampaignStatus::Scheduled)
                        <p class="text-sm">{{ __('admin.campaigns.scheduled_for', ['time' => $campaign->scheduled_at?->translatedFormat('j M Y, H:i')]) }}</p>
                        <x-button size="sm" variant="outline" wire:click="cancelSchedule">{{ __('admin.campaigns.cancel_schedule') }}</x-button>
                    @else
                        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            @foreach ([
                                'recipients' => $campaign->recipients_count,
                                'sent' => $campaign->sent_count,
                                'failed' => $campaign->failed_count,
                                'remaining' => max(0, $campaign->recipients_count - $campaign->sent_count - $campaign->failed_count),
                            ] as $label => $value)
                                <div class="border border-line p-3">
                                    <dt class="text-[11px] font-bold tracking-[0.14em] text-ink-muted uppercase">{{ __('admin.campaigns.'.$label) }}</dt>
                                    <dd class="mt-1 text-2xl font-extrabold">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <p class="text-xs text-ink-muted">
                            {{ __('admin.campaigns.started_at') }}: {{ $campaign->started_at?->translatedFormat('j M Y, H:i') ?? '–' }}
                            · {{ __('admin.campaigns.finished_at') }}: {{ $campaign->finished_at?->translatedFormat('j M Y, H:i') ?? '–' }}
                        </p>
                        @if ($status === CampaignStatus::Sending)
                            <p class="form-help">{{ __('admin.campaigns.sending_note', ['size' => config('newsletter.batch_size'), 'seconds' => config('newsletter.batch_delay_seconds')]) }}</p>
                        @endif
                    @endif
                </section>
            @endif

            <fieldset class="space-y-6" @disabled(! $editable)>
                <section class="admin-card space-y-5" aria-labelledby="campaign-content">
                    <h2 id="campaign-content" class="admin-heading">{{ __('admin.campaigns.sections.content') }}</h2>
                    <div>
                        <label for="campaign-name" class="form-label">{{ __('admin.campaigns.fields.name') }}</label>
                        <input id="campaign-name" type="text" wire:model.blur="name" maxlength="120" class="form-input" required>
                        <x-admin.field-error for="name" />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="campaign-subject" class="form-label">{{ __('admin.campaigns.fields.subject') }}</label>
                            <input id="campaign-subject" type="text" wire:model.live.debounce.500ms="subject" maxlength="150" class="form-input" required>
                            <x-admin.field-error for="subject" />
                        </div>
                        <div>
                            <label for="campaign-preheader" class="form-label">{{ __('admin.campaigns.fields.preheader') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                            <input id="campaign-preheader" type="text" wire:model.live.debounce.500ms="preheader" maxlength="200" class="form-input">
                            <p class="form-help">{{ __('admin.campaigns.fields.preheader_help') }}</p>
                            <x-admin.field-error for="preheader" />
                        </div>
                    </div>
                    <div>
                        <label for="campaign-heading" class="form-label">{{ __('admin.campaigns.fields.heading') }}</label>
                        <input id="campaign-heading" type="text" wire:model.live.debounce.500ms="heading" maxlength="150" class="form-input" required>
                        <x-admin.field-error for="heading" />
                    </div>
                    <div>
                        <label for="campaign-body" class="form-label">{{ __('admin.campaigns.fields.body') }}</label>
                        <textarea id="campaign-body" wire:model.live.debounce.700ms="body" rows="8" maxlength="5000" class="form-input" required></textarea>
                        <p class="form-help">{{ __('admin.campaigns.fields.body_help') }}</p>
                        <x-admin.field-error for="body" />
                    </div>
                </section>

                <section class="admin-card space-y-5" aria-labelledby="campaign-hero">
                    <h2 id="campaign-hero" class="admin-heading">{{ __('admin.campaigns.sections.hero') }}</h2>
                    <div>
                        <label for="campaign-hero-file" class="form-label">{{ __('admin.images.choose_files') }}</label>
                        <input id="campaign-hero-file" type="file" wire:model="hero" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:font-bold file:tracking-[0.12em] file:text-surface file:uppercase">
                        <p class="form-help">{{ __('admin.campaigns.fields.hero_help', ['size' => intdiv($maxHeroKb, 1024)]) }}</p>
                        <p wire:loading wire:target="hero" class="form-help">{{ __('admin.images.uploading') }}</p>
                        <x-admin.field-error for="hero" />
                    </div>
                    @if ($heroPreviewUrl)
                        <img src="{{ $heroPreviewUrl }}" alt="" class="max-h-48 w-auto border border-line">
                        <div>
                            <label for="campaign-hero-alt" class="form-label">{{ __('admin.images.alt') }}</label>
                            <input id="campaign-hero-alt" type="text" wire:model.blur="heroAlt" maxlength="255" class="form-input">
                            <p class="form-help">{{ __('admin.images.alt_help') }}</p>
                            <x-admin.field-error for="heroAlt" />
                        </div>
                    @endif
                    @if ($campaign?->hero_image_path && ! $hero)
                        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-flame">
                            <input type="checkbox" wire:model.live="removeHero" class="accent-accent">
                            {{ __('admin.campaigns.fields.remove_hero') }}
                        </label>
                    @endif
                </section>

                <section class="admin-card space-y-5" aria-labelledby="campaign-products">
                    <h2 id="campaign-products" class="admin-heading">{{ __('admin.campaigns.sections.products') }}</h2>
                    <p class="form-help mt-0">{{ __('admin.campaigns.fields.products_help', ['max' => \App\Models\EmailCampaign::MAX_PRODUCTS]) }}</p>
                    <x-admin.field-error for="productIds" />

                    @if ($selectedProducts->isEmpty())
                        <p class="text-sm text-ink-muted">{{ __('admin.campaigns.no_products') }}</p>
                    @else
                        <ol class="space-y-2">
                            @foreach ($selectedProducts as $product)
                                <li wire:key="selected-{{ $product->id }}" class="flex items-center gap-3 border border-line p-2">
                                    <div class="size-12 shrink-0 overflow-hidden bg-surface-strong">
                                        @if ($image = $product->primaryImage())
                                            <img src="{{ $image->url() }}" alt="" class="size-full object-cover" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold">{{ $product->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ \App\Support\Rupiah::format($product->fromPrice()) }}</p>
                                    </div>
                                    @if ($editable)
                                        <div class="flex shrink-0 gap-1">
                                            <x-button size="sm" variant="ghost" wire:click="moveProduct({{ $product->id }}, -1)" aria-label="{{ __('admin.campaigns.move_up') }}: {{ $product->name }}">↑</x-button>
                                            <x-button size="sm" variant="ghost" wire:click="moveProduct({{ $product->id }}, 1)" aria-label="{{ __('admin.campaigns.move_down') }}: {{ $product->name }}">↓</x-button>
                                            <x-button size="sm" variant="ghost" class="text-flame" wire:click="removeProduct({{ $product->id }})">{{ __('admin.campaigns.remove_product') }}</x-button>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    @if ($editable && count($productIds) < \App\Models\EmailCampaign::MAX_PRODUCTS)
                        <div>
                            <label for="campaign-product-search" class="form-label">{{ __('admin.campaigns.fields.product_search') }}</label>
                            <input id="campaign-product-search" type="search" wire:model.live.debounce.300ms="productSearch" class="form-input" autocomplete="off">
                        </div>
                        @if (trim($productSearch) !== '')
                            <ul class="space-y-1">
                                @forelse ($productResults as $product)
                                    <li wire:key="result-{{ $product->id }}" class="flex items-center justify-between gap-3 border border-line/60 px-3 py-2 text-sm">
                                        <span class="truncate">{{ $product->name }} <span class="text-ink-muted">· {{ \App\Support\Rupiah::format($product->fromPrice()) }}</span></span>
                                        <x-button size="sm" variant="outline" wire:click="addProduct({{ $product->id }})">{{ __('admin.campaigns.add_product') }}</x-button>
                                    </li>
                                @empty
                                    <li class="text-sm text-ink-muted">{{ __('admin.campaigns.no_results') }}</li>
                                @endforelse
                            </ul>
                        @endif
                    @endif
                </section>

                <section class="admin-card space-y-5" aria-labelledby="campaign-button">
                    <h2 id="campaign-button" class="admin-heading">{{ __('admin.campaigns.sections.button') }}</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="campaign-button-text" class="form-label">{{ __('admin.campaigns.fields.button_text') }}</label>
                            <input id="campaign-button-text" type="text" wire:model.live.debounce.500ms="buttonText" maxlength="60" class="form-input">
                            <x-admin.field-error for="buttonText" />
                        </div>
                        <div>
                            <label for="campaign-button-url" class="form-label">{{ __('admin.campaigns.fields.button_url') }}</label>
                            <input id="campaign-button-url" type="text" wire:model.blur="buttonUrl" maxlength="500" class="form-input font-mono">
                            <p class="form-help">{{ __('admin.campaigns.fields.button_url_help') }}</p>
                            <x-admin.field-error for="buttonUrl" />
                        </div>
                    </div>
                </section>

                @if ($editable)
                    <div class="flex flex-wrap gap-3">
                        <x-button wire:click="save" wire:loading.attr="disabled" wire:target="save,hero">{{ __('admin.save') }}</x-button>
                    </div>
                @endif
            </fieldset>

            <section class="admin-card space-y-4" aria-labelledby="campaign-test">
                <h2 id="campaign-test" class="admin-heading">{{ __('admin.campaigns.sections.test') }}</h2>
                <form wire:submit="sendTest" class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end" novalidate>
                    <div>
                        <label for="campaign-test-email" class="form-label">{{ __('admin.campaigns.test_email') }}</label>
                        <input id="campaign-test-email" type="email" wire:model="testEmail" class="form-input" required>
                    </div>
                    <x-button type="submit" size="sm" variant="outline" wire:loading.attr="disabled" wire:target="sendTest">{{ __('admin.campaigns.test_submit') }}</x-button>
                </form>
                <x-admin.field-error for="testEmail" />
                @if ($notice)
                    <p role="status" class="border border-flame/40 bg-ember/60 px-3 py-2 text-sm">{{ $notice }}</p>
                @endif
                <p class="form-help">{{ __('admin.campaigns.test_help') }}</p>
            </section>

            @if ($editable)
                <section class="admin-card space-y-4 border-accent/50" aria-labelledby="campaign-send">
                    <h2 id="campaign-send" class="admin-heading">{{ __('admin.campaigns.sections.send') }}</h2>
                    <p class="text-sm text-ink-muted">{{ trans_choice('admin.campaigns.subscribed_count', $subscribedCount, ['count' => $subscribedCount]) }}</p>

                    @if ($confirmingSend)
                        <div class="space-y-4 border border-accent/60 bg-surface-deep p-4" role="alertdialog" aria-labelledby="campaign-confirm-heading">
                            <h3 id="campaign-confirm-heading" class="admin-heading">{{ __('admin.campaigns.confirm_heading') }}</h3>
                            @if ($subscribedCount === 0)
                                <p class="text-sm text-flame">{{ __('admin.campaigns.no_subscribers') }}</p>
                            @endif
                            <p class="text-sm">
                                @if ($scheduleAt !== '')
                                    {{ __('admin.campaigns.confirm_schedule_text', ['subject' => $subject, 'time' => \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i', $scheduleAt)->translatedFormat('j M Y, H:i'), 'count' => $subscribedCount]) }}
                                @else
                                    {{ __('admin.campaigns.confirm_text', ['subject' => $subject, 'count' => $subscribedCount]) }}
                                @endif
                            </p>
                            <label class="flex cursor-pointer items-start gap-2 text-sm">
                                <input type="checkbox" wire:model="sendConfirmed" class="mt-0.5 accent-accent">
                                {{ __('admin.campaigns.confirm_checkbox') }}
                            </label>
                            <x-admin.field-error for="sendConfirmed" />
                            <div class="flex flex-wrap gap-3">
                                <x-button size="sm" wire:click="send" wire:loading.attr="disabled" wire:target="send">{{ $scheduleAt !== '' ? __('admin.campaigns.confirm_schedule_submit') : __('admin.campaigns.confirm_submit') }}</x-button>
                                <x-button size="sm" variant="ghost" wire:click="cancelSend">{{ __('admin.cancel') }}</x-button>
                            </div>
                        </div>
                    @else
                        <div>
                            <label for="campaign-schedule" class="form-label">{{ __('admin.campaigns.schedule_at') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
                            <input id="campaign-schedule" type="datetime-local" wire:model="scheduleAt" class="form-input">
                            <p class="form-help">{{ __('admin.campaigns.schedule_help') }}</p>
                            <x-admin.field-error for="scheduleAt" />
                        </div>
                        <x-button size="sm" wire:click="askSend" wire:loading.attr="disabled" wire:target="askSend">{{ __('admin.campaigns.send_submit') }}</x-button>
                    @endif
                </section>
            @endif
        </div>

        <section class="admin-card space-y-3 2xl:sticky 2xl:top-6 2xl:self-start" aria-labelledby="campaign-preview">
            <h2 id="campaign-preview" class="admin-heading">{{ __('admin.campaigns.sections.preview') }}</h2>
            <div class="border border-line bg-surface-deep p-3 text-sm">
                <p><span class="text-ink-muted">{{ __('admin.campaigns.subject') }}:</span> {{ $subject ?: '–' }}</p>
                @if ($preheader !== '')
                    <p class="text-ink-muted">{{ $preheader }}</p>
                @endif
            </div>
            {{-- srcdoc + sandbox tanpa allow-scripts: HTML email tidak bisa menjalankan kode. allow-same-origin hanya
                 supaya gambar dari toko ikut dimuat (frame ber-origin kosong diblokir mengakses localhost). --}}
            <iframe title="{{ __('admin.campaigns.preview_title') }}" sandbox="allow-same-origin" srcdoc="{{ $previewHtml }}" class="h-[50rem] w-full border border-line bg-surface-deep" wire:key="preview-{{ md5($previewHtml) }}"></iframe>
            <p class="form-help">{{ __('admin.campaigns.preview_help') }}</p>
        </section>
    </div>
</div>
