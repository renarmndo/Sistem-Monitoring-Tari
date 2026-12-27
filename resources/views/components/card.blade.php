@props([
    'title' => null,
    'description' => null,
    'padded' => true,
])

<div {{ $attributes->merge(['class' => 'flex flex-col rounded-lg border border-line bg-surface']) }}>
    @if ($title || isset($header) || isset($actions))
        <div class="flex min-h-[56px] flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3 sm:px-5">
            <div>
                @if (isset($header))
                    {{ $header }}
                @else
                    <h2 class="text-base font-semibold text-ink">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-xs text-ink-3">{{ $description }}</p>
                    @endif
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['flex-1', 'p-4 sm:p-5' => $padded])>
        {{ $slot }}
    </div>
</div>
