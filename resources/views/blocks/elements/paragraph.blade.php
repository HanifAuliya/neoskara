@php
    $size = ['sm' => 'text-sm', 'md' => 'text-base md:text-[17px]', 'lg' => 'text-lg md:text-xl'][$element['size']] ?? 'text-base';
@endphp

{{-- HTML sudah disanitasi saat disimpan (App\Support\RichText) dan dibersihkan lagi di sini sebagai lapisan kedua. --}}
<div class="{{ $size }} space-y-3 text-ink-muted [&_a]:text-ink [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:text-accent [&_strong]:text-ink">{!! \App\Support\RichText::sanitize($element['html']) !!}</div>
