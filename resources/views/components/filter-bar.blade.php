@props([
    'action' => null,
    'searchName' => 'search',
    'searchPlaceholder' => 'Cari...',
    'hideSearch' => false,
    'showPerPage' => true,
    'preserve' => [],
])

@php
    $actionUrl = $action ?? url()->current();
    $queryKeys = collect(request()->query())
        ->except(array_merge(['page', 'per_page'], $preserve))
        ->filter(fn ($value) => filled($value));
    $hasActiveFilter = $queryKeys->isNotEmpty();

    $resetUrl = $actionUrl;
    if (! empty($preserve)) {
        $preservedParams = array_filter(request()->only($preserve), fn ($v) => filled($v));
        if (! empty($preservedParams)) {
            $resetUrl .= '?'.http_build_query($preservedParams);
        }
    }

    $currentPerPage = (int) request()->query('per_page', 10);
@endphp

<form method="GET" action="{{ $actionUrl }}" {{ $attributes->merge(['class' => 'flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between']) }} data-print-hide>
    @foreach ($preserve as $key)
        @if (request()->filled($key))
            <input type="hidden" name="{{ $key }}" value="{{ request()->query($key) }}">
        @endif
    @endforeach

    <div class="flex flex-wrap items-center gap-2">
        @if ($showPerPage)
            <label class="inline-flex items-center gap-1.5 text-xs text-ink-2">
                <span>Tampil</span>
                <select
                    name="per_page"
                    onchange="this.form.submit()"
                    class="h-9 rounded-md border border-line-strong bg-surface px-2 text-xs text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                >
                    @foreach ([10, 25, 50] as $size)
                        <option value="{{ $size }}" @selected($currentPerPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>
        @endif

        {{ $slot }}
    </div>

    <div class="flex flex-wrap items-center gap-2">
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

        <x-button type="submit" variant="secondary" size="md">Filter</x-button>

        @if ($hasActiveFilter)
            <x-button :href="$resetUrl" variant="ghost" size="md">Reset</x-button>
        @endif
    </div>
</form>
