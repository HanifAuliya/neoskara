<span {{ $attributes->class('inline-flex items-baseline gap-2') }}>
    <span @class(['font-bold', 'text-accent' => $formattedCompareAt()])>{{ $formatted() }}</span>
    @if ($formattedCompareAt())
        <s class="text-xs text-ink-subtle">{{ $formattedCompareAt() }}</s>
    @endif
</span>
