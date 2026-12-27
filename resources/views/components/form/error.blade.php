@props([
    'name',
    'bag' => 'default',
])

@php
    $errorBag = isset($errors) ? $errors->getBag($bag) : new \Illuminate\Support\MessageBag;
@endphp

@if ($errorBag->has($name))
    <p {{ $attributes->merge(['class' => 'mt-1 text-xs text-danger-text']) }}>
        {{ $errorBag->first($name) }}
    </p>
@endif
