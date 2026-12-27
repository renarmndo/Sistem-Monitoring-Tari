@props([
    'label',
    'value',
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface border border-line rounded-lg p-4']) }}>
    <p class="text-xs font-medium text-ink-3">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-ink-2">{{ $hint }}</p>
    @endif
</div>
