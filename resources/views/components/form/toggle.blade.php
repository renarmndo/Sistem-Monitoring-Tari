@props([
    'name',
    'label',
    'id' => null,
    'description' => null,
    'checked' => false,
    'bag' => 'default',
])

@php
    $inputId = $id ?? $name;
    $isChecked = (bool) old($name, $checked);
@endphp

<div>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <label for="{{ $inputId }}" class="block text-sm font-medium text-ink cursor-pointer">
                {{ $label }}
            </label>
            @if ($description)
                <p class="mt-0.5 text-xs text-ink-3">{{ $description }}</p>
            @endif
        </div>

        <div class="shrink-0 pt-0.5">
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="relative inline-flex items-center cursor-pointer">
                <input
                    id="{{ $inputId }}"
                    type="checkbox"
                    name="{{ $name }}"
                    value="1"
                    @checked($isChecked)
                    {{ $attributes->merge(['class' => 'peer sr-only']) }}
                >
                <span class="h-5 w-9 rounded-full bg-line-strong transition-colors peer-checked:bg-brand peer-focus:ring-2 peer-focus:ring-brand/30 peer-focus:ring-offset-1 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
            </label>
        </div>
    </div>

    <x-form.error :name="$name" :bag="$bag" />
</div>
