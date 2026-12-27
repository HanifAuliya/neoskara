@php
    $ratio = [
        'square' => 'aspect-square',
        'portrait' => 'aspect-[3/4]',
        'landscape' => 'aspect-[4/3]',
        'wide' => 'aspect-[16/9]',
    ][$element['ratio']] ?? '';
@endphp

<x-photo :photo="$element['photo']" :ratio="$ratio" />
