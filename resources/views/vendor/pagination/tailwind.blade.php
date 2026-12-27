@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-ink-2 tabular-nums">
            Menampilkan
            <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-medium text-ink">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="inline-flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-8 items-center rounded-md border border-line bg-neutral-bg px-2.5 text-xs text-ink-3 cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-8 items-center rounded-md border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink hover:bg-neutral-bg">
                    Sebelumnya
                </a>
            @endif

            <div class="hidden sm:inline-flex items-center gap-1">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex h-8 min-w-8 items-center justify-center px-2 text-xs text-ink-3">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-brand px-2.5 text-xs font-medium text-white tabular-nums">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink hover:bg-neutral-bg tabular-nums">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-8 items-center rounded-md border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink hover:bg-neutral-bg">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex h-8 items-center rounded-md border border-line bg-neutral-bg px-2.5 text-xs text-ink-3 cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>
    </nav>
@elseif ($paginator->total() > 0)
    <p class="text-xs text-ink-2 tabular-nums">
        Menampilkan
        <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
        dari
        <span class="font-medium text-ink">{{ $paginator->total() }}</span>
        data
    </p>
@endif
