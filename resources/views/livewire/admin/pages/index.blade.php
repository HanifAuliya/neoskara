<div class="space-y-8">
    <x-admin.page-header :title="__('admin.pages.title')" />

    <div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_24rem]">
        <section class="admin-card space-y-4" aria-labelledby="pages-list">
            <h2 id="pages-list" class="admin-heading">{{ __('admin.pages.list') }}</h2>

            <div class="relative overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left text-sm">
                    <thead class="text-[11px] tracking-[0.12em] text-ink-muted uppercase">
                        <tr class="border-b border-line">
                            <th class="py-2 pr-4 font-bold">{{ __('admin.pages.fields.title') }}</th>
                            <th class="py-2 pr-4 font-bold">{{ __('admin.pages.address') }}</th>
                            <th class="py-2 pr-4 font-bold">{{ __('admin.pages.status') }}</th>
                            <th class="py-2 font-bold"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([...$special, ...$pages] as $page)
                            <tr class="border-b border-line" wire:key="page-{{ $page->id }}">
                                <td class="py-3 pr-4 font-semibold">{{ $page->title }} @if ($page->isSpecial()) <span class="ml-1 text-[10px] tracking-[0.12em] text-ink-subtle uppercase">{{ $page->kind->label() }}</span> @endif</td>
                                <td class="py-3 pr-4 text-ink-muted">
                                    @if ($page->publicUrl() !== null && $page->isPublished())
                                        <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener" class="hover:text-ink">{{ parse_url($page->publicUrl(), PHP_URL_PATH) ?: '/' }} ↗</a>
                                    @elseif ($page->publicUrl() !== null)
                                        {{ parse_url($page->publicUrl(), PHP_URL_PATH) }}
                                    @else
                                        {{ __('admin.pages.all_pages') }}
                                    @endif
                                </td>
                                <td class="py-3 pr-4">
                                    @if (! $page->isPublished())
                                        <x-badge variant="outline">{{ __('admin.pages.status_unpublished') }}</x-badge>
                                    @elseif ($page->hasUnpublishedChanges())
                                        <x-badge>{{ __('admin.pages.status_draft') }}</x-badge>
                                    @else
                                        <x-badge variant="outline">{{ __('admin.pages.status_published') }}</x-badge>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    @php
                                        $editor = match (true) {
                                            $page->isHome() => route('admin.home.edit'),
                                            $page->kind === \App\Enums\PageKind::Header => route('admin.site.header'),
                                            $page->kind === \App\Enums\PageKind::Footer => route('admin.site.footer'),
                                            default => route('admin.pages.edit', $page),
                                        };
                                    @endphp
                                    <a href="{{ $editor }}" wire:navigate class="text-xs font-bold tracking-[0.12em] text-flame uppercase hover:underline">{{ __('admin.pages.open_editor') }}</a>
                                    <button type="button" wire:click="edit({{ $page->id }})" class="ml-3 text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-ink">{{ __('admin.pages.details') }}</button>
                                    @unless ($page->isSpecial())
                                        <button type="button" wire:click="delete({{ $page->id }})" wire:confirm="{{ __('admin.pages.delete_confirm', ['title' => $page->title]) }}" class="ml-3 text-xs font-bold tracking-[0.12em] text-ink-muted uppercase hover:text-accent">{{ __('admin.delete') }}</button>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card" aria-labelledby="page-form">
            <h2 id="page-form" class="admin-heading">{{ $editingId === null ? __('admin.pages.create') : __('admin.pages.edit_details') }}</h2>
            <form wire:submit="save" class="mt-4 space-y-4">
                <div>
                    <label for="page-title" class="form-label">{{ __('admin.pages.fields.title') }}</label>
                    <input id="page-title" type="text" wire:model.live.debounce.500ms="title" maxlength="120" class="form-input" required>
                    <x-admin.field-error for="title" />
                </div>
                @php($specialEditing = $editingId !== null && \App\Models\Page::query()->find($editingId)?->isSpecial())
                @unless ($specialEditing)
                    <div>
                        <label for="page-slug" class="form-label">{{ __('admin.fields.slug') }}</label>
                        <div class="flex items-center gap-1 text-sm text-ink-muted">/halaman/<input id="page-slug" type="text" wire:model="slug" maxlength="80" class="form-input"></div>
                        <p class="form-help">{{ __('admin.fields.slug_help') }}</p>
                        <x-admin.field-error for="slug" />
                    </div>
                @endunless
                <div>
                    <label for="page-meta" class="form-label">{{ __('admin.pages.fields.meta') }} <span class="tracking-normal normal-case">({{ __('admin.optional') }})</span></label>
                    <textarea id="page-meta" rows="3" wire:model="metaDescription" maxlength="300" class="form-input"></textarea>
                    <p class="form-help">{{ __('admin.pages.fields.meta_help') }}</p>
                    <x-admin.field-error for="metaDescription" />
                </div>
                <div class="flex gap-3">
                    <x-button type="submit" size="sm">{{ $editingId === null ? __('admin.pages.create_button') : __('admin.save') }}</x-button>
                    @if ($editingId !== null)
                        <x-button type="button" size="sm" variant="ghost" wire:click="create">{{ __('admin.cancel') }}</x-button>
                    @endif
                </div>
                @if ($editingId === null)
                    <p class="form-help">{{ __('admin.pages.create_help') }}</p>
                @endif
            </form>
        </section>
    </div>
</div>
