@props([
    'href' => null,
    'variant' => 'default',
    'type' => 'button',
])

@php
    $colorClass = match ($variant) {
        'danger' => 'text-danger-text hover:bg-danger-bg/70',
        'success' => 'text-success-text hover:bg-success-bg/70',
        'brand' => 'text-brand hover:bg-brand-tint',
        default => 'text-ink-2 hover:bg-neutral-bg hover:text-ink',
    };

    $classes = 'flex w-full items-center rounded-md px-2.5 py-1.5 text-left text-sm transition-colors cursor-pointer '.$colorClass;
@endphp

@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" role="menuitem" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
