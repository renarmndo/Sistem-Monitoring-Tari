@props(['items' => []])

@php
    $count = count($items);
@endphp

@if ($count > 0)
    <nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'min-w-0 flex items-center text-[13px]']) }}>
        <ol class="flex items-center min-w-0">
            @foreach ($items as $index => $item)
                @php
                    $isLast = $index === $count - 1;
                    $isParentOfLast = $index === $count - 2;
                    $hideOnMobile = $count > 2 && ! $isLast && ! $isParentOfLast;
                @endphp

                @if ($count > 2 && $index === $count - 2)
                    <li class="inline-flex items-center sm:hidden text-ink-3" aria-hidden="true">
                        <span>...</span>
                        <span class="mx-1.5 text-[#A1A1AA] text-xs select-none">&gt;</span>
                    </li>
                @endif

                <li @class([
                    'inline-flex items-center min-w-0',
                    'hidden sm:inline-flex' => $hideOnMobile,
                ])>
                    @if ($index > 0)
                        <span @class([
                            'mx-1.5 text-[#A1A1AA] text-xs select-none',
                            'hidden sm:inline' => $count > 2 && $isParentOfLast,
                        ]) aria-hidden="true">&gt;</span>
                    @endif

                    @if (! $isLast && ! empty($item['url']))
                        <a href="{{ $item['url'] }}" class="text-ink-2 hover:text-brand transition-colors truncate max-w-[140px] sm:max-w-[200px]">
                            {{ $item['label'] }}
                        </a>
                    @else
                        <span class="font-medium text-ink truncate max-w-[180px] sm:max-w-[240px]" aria-current="page">
                            {{ $item['label'] }}
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
