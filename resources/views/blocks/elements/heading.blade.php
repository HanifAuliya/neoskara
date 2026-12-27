@php
    $size = [
        'sm' => 'text-[clamp(1.5rem,2.6vw,2rem)]',
        'md' => 'text-[clamp(2rem,4vw,3.25rem)]',
        'lg' => 'text-[clamp(2.75rem,6vw,5rem)]',
        'xl' => 'text-[clamp(3.5rem,9vw,8rem)]',
    ][$element['size']] ?? 'text-[clamp(2rem,4vw,3.25rem)]';
    $tag = in_array($element['level'], ['h2', 'h3', 'h4'], true) ? $element['level'] : 'h2';
@endphp

<{{ $tag }} class="{{ $size }} leading-[0.95] font-extrabold tracking-tight uppercase [font-family:var(--font-heading)] [font-stretch:72%]">{{ $element['text'] }}</{{ $tag }}>
