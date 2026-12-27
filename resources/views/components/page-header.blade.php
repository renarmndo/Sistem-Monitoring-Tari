@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div>
        <h1 class="text-xl font-semibold text-ink leading-7">{{ $title }}</h1>
        @if ($description)
            <p class="mt-0.5 text-sm text-ink-2">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2" data-print-hide>
            {{ $actions }}
        </div>
    @endisset
</div>
