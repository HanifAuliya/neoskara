@props(['parts' => null])

{{-- Label kecil di atas judul. `parts` dipisah garis miring, mis. Barabai / HST / Borneo. --}}
<p {{ $attributes->class('text-xs font-semibold tracking-brand text-ink-muted uppercase') }}>
    @if (is_array($parts))
        @foreach ($parts as $part)
            {{ $part }}@unless ($loop->last) <span aria-hidden="true">/</span> @endunless
        @endforeach
    @else
        {{ $slot }}
    @endif
</p>
