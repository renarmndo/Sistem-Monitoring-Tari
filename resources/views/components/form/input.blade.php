@props([
    'name',
    'label' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'bag' => 'default',
    'size' => 'md',
])

@php
    $inputId = $id ?? $name;
    $errorBag = isset($errors) ? $errors->getBag($bag) : new \Illuminate\Support\MessageBag;
    $hasError = $errorBag->has($name);
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $heightClass = $size === 'lg' ? 'h-10' : 'h-9';
@endphp

<div>
    @if ($label)
        <x-form.label :for="$inputId" :required="$required">{{ $label }}</x-form.label>
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ $resolvedValue }}" @endif
        @required($required)
        {{ $attributes->merge([
            'class' => 'w-full '.$heightClass.' rounded-md border bg-surface px-3 text-sm text-ink placeholder:text-ink-3 transition-colors focus:outline-none focus:ring-2 disabled:bg-neutral-bg disabled:text-ink-3 read-only:bg-neutral-bg read-only:text-ink-2 '.($hasError
                ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/15'
                : 'border-line-strong focus:border-brand focus:ring-brand/15'),
        ]) }}
    >

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-ink-3">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" :bag="$bag" />
</div>
