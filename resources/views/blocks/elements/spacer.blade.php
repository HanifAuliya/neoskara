@php
    $size = ['sm' => 'h-4', 'md' => 'h-10', 'lg' => 'h-20', 'xl' => 'h-32'][$element['size']] ?? 'h-10';
@endphp

<div @class([$size, 'flex items-center']) aria-hidden="true">
    @if ($element['divider'])
        <span class="block h-px w-full bg-line"></span>
    @endif
</div>
