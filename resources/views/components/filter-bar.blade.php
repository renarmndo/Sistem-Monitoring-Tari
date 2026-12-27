@props([
    'action' => null,
    'searchName' => 'search',
    'searchPlaceholder' => 'Cari...',
    'hideSearch' => false,
    'preserve' => [],
])

@php
    $actionUrl = $action ?? url()->current();
    $queryKeys = collect(request()->query())
        ->except(array_merge(['page'], $preserve))
        ->filter(fn ($value) => filled($value));
    $hasActiveFilter = $queryKeys->isNotEmpty();

    $resetUrl = $actionUrl;
    if (! empty($preserve)) {
        $preservedParams = array_filter(request()->only($preserve), fn ($v) => filled($v));
        if (! empty($preservedParams)) {
            $resetUrl .= '?'.http_build_query($preservedParams);
        }
    }
@endphp

<form method="GET" action="{{ $actionUrl }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }} data-print-hide>
    @foreach ($preserve as $key)
        @if (request()->filled($key))
            <input type="hidden" name="{{ $key }}" value="{{ request()->query($key) }}">
        @endif
    @endforeach

    @if (! $hideSearch)
        <div class="relative w-full sm:w-64">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-ink-3">
                <x-icon name="search" class="w-[15px] h-[15px]" />
            </span>
            <input
                type="search"
                name="{{ $searchName }}"
                value="{{ request()->query($searchName) }}"
                placeholder="{{ $searchPlaceholder }}"
                class="w-full h-9 rounded-md border border-line-strong bg-surface pl-8 pr-3 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
            >
        </div>
    @endif

    {{ $slot }}

    <x-button type="submit" variant="secondary" size="md">Filter</x-button>

    @if ($hasActiveFilter)
        <x-button :href="$resetUrl" variant="ghost" size="md">Reset</x-button>
    @endif
</form>
