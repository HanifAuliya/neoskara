{{-- Satu foto: unggah/ganti, titik fokus (klik), alt, keterangan. $path = lokasi di form.content, mis. "photos.0". --}}
@php
    $token = \App\Livewire\Admin\Forms\BlockForm::uploadToken($path);
    $id = 'photo-'.$token;
    $model = 'form.content.'.$path;
    // Logo tidak dipotong, jadi titik fokus tidak berguna di sana.
    $isLogo = str_ends_with($path, 'logo');
@endphp

<div class="space-y-3">
    @if (filled($photo['src']) && $isLogo)
        <img src="{{ \App\Support\PublicImage::url($photo['src']) }}" alt="" class="max-h-20 w-auto bg-surface-strong p-2">
    @elseif (filled($photo['src']))
        <x-admin.focus-picker :src="\App\Support\PublicImage::url($photo['src'])" model="{{ $model }}.focus" live wire:key="focus-{{ $token }}-{{ md5($photo['src']) }}" />
        <x-admin.field-error for="{{ $model }}.focus" />
    @else
        <p class="text-sm text-ink-muted">{{ __('admin.blocks.no_photo') }}</p>
    @endif
    <x-admin.field-error for="{{ $model }}.src" />

    <div>
        <label for="{{ $id }}-file" class="form-label">{{ filled($photo['src']) ? __('admin.blocks.replace_photo') : __('admin.images.choose_files') }}</label>
        <input id="{{ $id }}-file" type="file" wire:model="uploads.{{ $token }}" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink-muted file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:font-bold file:tracking-[0.12em] file:text-surface file:uppercase">
        <p class="form-help">{{ __('admin.blocks.photo_help', ['size' => intdiv($maxPhotoKb, 1024)]) }}</p>
        <p wire:loading wire:target="uploads.{{ $token }}" class="form-help">{{ __('admin.images.uploading') }}</p>
        <x-admin.field-error for="uploads.{{ $token }}" />
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label for="{{ $id }}-alt" class="form-label">{{ __('admin.images.alt') }}</label>
            <input id="{{ $id }}-alt" type="text" wire:model.live.debounce.700ms="{{ $model }}.alt" maxlength="255" class="form-input">
            <x-admin.field-error for="{{ $model }}.alt" />
        </div>
        <div>
            <label for="{{ $id }}-caption" class="form-label">{{ __('admin.blocks.caption') }} <span class="tracking-normal normal-case">({{ __('admin.optional') }})</span></label>
            <input id="{{ $id }}-caption" type="text" wire:model.live.debounce.700ms="{{ $model }}.caption" maxlength="80" class="form-input">
            <x-admin.field-error for="{{ $model }}.caption" />
        </div>
    </div>
</div>
