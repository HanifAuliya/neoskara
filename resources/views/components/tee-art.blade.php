@props([
    'base' => '#1e2a47',
    'trim' => '#d8b04c',
    'number' => '10',
])

{{-- Siluet jersey NeoFC (dekorasi, bukan foto produk). --}}
<svg {{ $attributes->class('drop-shadow-[0_18px_24px_rgb(0_0_0/0.5)]') }} viewBox="0 0 200 240" aria-hidden="true" focusable="false">
    <path d="M60 22 85 12q15 14 30 0l25 10 40 30-18 28-17-10v150H55V70l-17 10-18-28Z" fill="{{ $base }}" />
    <path d="M85 12q15 22 30 0" fill="none" stroke="rgb(255 255 255 / .14)" stroke-width="2" />
    <text x="76" y="96" text-anchor="middle" class="font-sans text-[22px] font-extrabold" fill="{{ $trim }}">{{ $number }}</text>
    <circle cx="124" cy="88" r="9" fill="none" stroke="{{ $trim }}" stroke-width="2" />
    <path d="M38 80 20 52M162 80l18-28" stroke="{{ $trim }}" stroke-width="4" />
</svg>
