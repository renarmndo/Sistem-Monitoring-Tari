@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'required' => false,
    'hint' => null,
    'bag' => 'default',
    'size' => 'md',
])

<x-form.input
    :name="$name"
    :label="$label"
    :id="$id"
    type="date"
    :value="$value"
    :required="$required"
    :hint="$hint"
    :bag="$bag"
    :size="$size"
    {{ $attributes->merge(['class' => 'tabular-nums']) }}
/>
