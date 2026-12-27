@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-md font-medium whitespace-nowrap transition-colors focus:outline-none focus:ring-2 focus:ring-brand/30 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';

    $variants = [
        'primary' => 'bg-brand text-white border border-transparent hover:bg-brand-hover',
        'secondary' => 'bg-white text-ink border border-line-strong hover:bg-neutral-bg',
        'success' => 'bg-[#065F46] text-white border border-transparent hover:bg-[#064E3B]',
        'danger' => 'bg-[#B91C1C] text-white border border-transparent hover:bg-[#991B1B]',
        'danger-outline' => 'bg-white text-[#B91C1C] border border-danger-border hover:bg-[#FEF2F2]',
        'ghost' => 'bg-transparent text-ink-2 border border-transparent hover:bg-neutral-bg hover:text-ink',
    ];

    $sizes = [
        'sm' => 'h-8 px-2.5 text-xs',
        'md' => 'h-9 px-3.5 text-sm',
        'lg' => 'h-10 px-5 text-sm',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
