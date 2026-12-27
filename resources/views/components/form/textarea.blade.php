@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 3,
    'required' => false,
    'hint' => null,
    'bag' => 'default',
])

@php
    $inputId = $id ?? $name;
    $errorBag = isset($errors) ? $errors->getBag($bag) : new \Illuminate\Support\MessageBag;
    $hasError = $errorBag->has($name);
    $resolvedValue = old($name, $value);
@endphp

<div>
    @if ($label)
        <x-form.label :for="$inputId" :required="$required">{{ $label }}</x-form.label>
    @endif

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @required($required)
        {{ $attributes->merge([
            'class' => 'w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-3 transition-colors focus:outline-none focus:ring-2 disabled:bg-neutral-bg disabled:text-ink-3 '.($hasError
                ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/15'
                : 'border-line-strong focus:border-brand focus:ring-brand/15'),
        ]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hint && ! $hasError)
        <p class="mt-1 text-xs text-ink-3">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" :bag="$bag" />
</div>
