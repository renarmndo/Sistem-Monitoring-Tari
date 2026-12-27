@props([
    'for' => null,
    'required' => false,
])

<label @if ($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink mb-1.5']) }}>
    {{ $slot }}
    @if ($required)
        <span class="text-[#B91C1C]" aria-hidden="true">*</span>
    @endif
</label>
