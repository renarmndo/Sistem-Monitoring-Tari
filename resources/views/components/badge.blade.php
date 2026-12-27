@props(['variant' => 'neutral'])

@php
    $variants = [
        'warning' => 'bg-warning-bg text-warning-text border-warning-border',
        'success' => 'bg-success-bg text-success-text border-success-border',
        'danger' => 'bg-danger-bg text-danger-text border-danger-border',
        'neutral' => 'bg-neutral-bg text-neutral-text border-neutral-border',
        'brand' => 'bg-brand-tint text-brand border-[#F5C6D8]',
    ];

    $classes = 'inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium leading-4 whitespace-nowrap '.($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
