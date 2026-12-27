@props([
    'name',
    'label' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'required' => false,
    'hint' => null,
    'bag' => 'default',
    'size' => 'md',
])

@php
    $inputId = $id ?? $name;
    $errorBag = isset($errors) ? $errors->getBag($bag) : new \Illuminate\Support\MessageBag;
    $hasError = $errorBag->has($name);
    $currentValue = old($name, $selected);
    $heightClass = $size === 'lg' ? 'h-10' : 'h-9';
@endphp

<div>
    @if ($label)
        <x-form.label :for="$inputId" :required="$required">{{ $label }}</x-form.label>
    @endif

    <select
        id="{{ $inputId }}"
        name="{{ $name }}"
        @required($required)
        {{ $attributes->merge([
            'class' => 'w-full '.$heightClass.' rounded-md border bg-surface px-3 text-sm text-ink transition-colors focus:outline-none focus:ring-2 disabled:bg-neutral-bg disabled:text-ink-3 '.($hasError
                ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/15'
                : 'border-line-strong focus:border-brand focus:ring-brand/15'),
        ]) }}
    >
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $currentValue === (string) $optValue)>
                {{ $optLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-ink-3">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" :bag="$bag" />
</div>
