{{-- Satu foto blok beranda: unggah/ganti, titik fokus (klik), alt, keterangan. $path = lokasi di `content`, mis. "photos.0". --}}
@php
    $token = \App\Livewire\Admin\Home\Editor::uploadToken($path);
    $id = 'photo-'.$token;
@endphp

<div class="space-y-3">
    @if (filled($photo['src']))
        <x-admin.focus-picker :src="\App\Support\PublicImage::url($photo['src'])" model="content.{{ $path }}.focus" wire:key="focus-{{ $token }}-{{ md5($photo['src']) }}" />
        <x-admin.field-error for="content.{{ $path }}.focus" />
    @else
        <p class="text-sm text-ink-muted">{{ __('admin.home.no_photo') }}</p>
    @endif
    <x-admin.field-error for="content.{{ $path }}.src" />

    <div>
        <label for="{{ $id }}-file" class="form-label">{{ filled($photo['src']) ? __('admin.home.replace_photo') : __('admin.images.choose_files') }}</label>
        <input id="{{ $id }}-file" type="file" wire:model="uploads.{{ $token }}" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:font-bold file:tracking-[0.12em] file:text-surface file:uppercase">
        <p class="form-help">{{ __('admin.home.photo_help', ['size' => intdiv($maxPhotoKb, 1024)]) }}</p>
        <p wire:loading wire:target="uploads.{{ $token }}" class="form-help">{{ __('admin.images.uploading') }}</p>
        <x-admin.field-error for="uploads.{{ $token }}" />
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="{{ $id }}-alt" class="form-label">{{ __('admin.images.alt') }}</label>
            <input id="{{ $id }}-alt" type="text" wire:model="content.{{ $path }}.alt" maxlength="255" class="form-input">
            <x-admin.field-error for="content.{{ $path }}.alt" />
        </div>
        <div>
            <label for="{{ $id }}-caption" class="form-label">{{ __('admin.home.caption') }} <span class="normal-case tracking-normal">({{ __('admin.optional') }})</span></label>
            <input id="{{ $id }}-caption" type="text" wire:model="content.{{ $path }}.caption" maxlength="80" class="form-input">
            <x-admin.field-error for="content.{{ $path }}.caption" />
        </div>
    </div>
</div>
